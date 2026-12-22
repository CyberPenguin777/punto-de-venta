<?php

namespace backend\controllers;

use common\models\Producto;
use backend\models\ProductoSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;
use common\services\InventarioService;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\UploadedFile;
use Yii;
use yii\helpers\Html;
use common\models\ConteoFisicoSesion;
use common\models\ConteoFisicoDetalle;

/**
 * ProductoController implements the CRUD actions for Producto model.
 */
class ProductoController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'rules' => [
                        [
                            'allow' => true,
                            'actions' => [
                                'index', 'view', 'create', 'update', 'delete', 'toggle-activo', 'ajuste-masivo', 'exportar-inventario-pdf', 'exportar-pdf-conteo', 'create-ajax', 'get-form',
                                'ajax-ingreso', 'ajax-ajuste', 'ajax-cambiar-estado-lote',
                                'ajax-busqueda-toma', 'ajax-agregar-toma', 'ajax-quitar-toma', 
                                'ajax-limpiar-toma', 'ajax-procesar-masivo', 'ajax-validar-clave', 'ajax-guardar-conteo'
                            ],
                            'roles' => ['Administrador', 'SuperAdmin'],
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                        'toggle-activo' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Producto models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ProductoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Registro de inventario físico (Toma Física)
     * Soporta flujo incremental con buscador en vivo y lista de trabajo persistente.
     */
    public function actionAjusteMasivo()
    {
        $session = Yii::$app->session;
        
        $origen = Yii::$app->request->get('origen');
        if ($origen !== null) {
            $session->set('toma_fisica_origen', $origen);
        } elseif (Yii::$app->request->get('init') == 1) {
            $session->set('toma_fisica_origen', 'productos');
        } elseif (!$session->has('toma_fisica_origen')) {
            $session->set('toma_fisica_origen', 'sidebar');
        }

        // Si el usuario pide expresamente vaciar, o no está inicializado o la lista está vacía
        $toma = $session->get('toma_fisica');
        if (Yii::$app->request->get('init') == 1 || !$session->has('toma_fisica') || empty($toma['ids'])) {
            $activeProducts = Producto::find()
                ->where(['activo' => 1])
                ->orderBy(['stock_total' => SORT_DESC])
                ->all();

            $activeProductIds = [];
            $conteos = [];
            $originalStocks = [];
            foreach ($activeProducts as $p) {
                $activeProductIds[] = $p->id;
                $conteos[$p->id] = '';
                $originalStocks[$p->id] = (float)$p->stock_total;
            }

            $toma = [
                'ids' => $activeProductIds,
                'procesados' => [],
                'conteos' => $conteos,
                'original_stocks' => $originalStocks
            ];
            $session->set('toma_fisica', $toma);

            if (Yii::$app->request->get('init') == 1) {
                return $this->redirect(['ajuste-masivo']);
            }
        } else {
            // Garantizar que todos los productos activos de la base de datos estén en la sesión
            // (por si alguno fue eliminado en pruebas pasadas)
            $activeProducts = Producto::find()->where(['activo' => 1])->all();
            $changed = false;

            if (!isset($toma['original_stocks'])) {
                $toma['original_stocks'] = [];
                $changed = true;
            }

            foreach ($activeProducts as $p) {
                if (!in_array($p->id, $toma['ids'])) {
                    $toma['ids'][] = $p->id;
                    $toma['conteos'][$p->id] = '';
                    $toma['original_stocks'][$p->id] = (float)$p->stock_total;
                    $changed = true;
                }
            }

            if ($changed) {
                $session->set('toma_fisica', $toma);
            }
        }
        
        // El GridView principal muestra todos los productos de la toma
        $query = Producto::find()->where(['id' => $toma['ids']]);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => false,
            'sort' => ['defaultOrder' => ['stock_total' => SORT_DESC]]
        ]);

        return $this->render('ajuste_masivo', [
            'dataProvider' => $dataProvider,
            'procesados' => $toma['procesados'],
            'conteos' => $toma['conteos'] ?? [],
            'mostrarBotonVolver' => ($session->get('toma_fisica_origen') !== 'sidebar'),
        ]);
    }

    /**
     * AJAX: Búsqueda rápida para la tabla de selección (arriba)
     */
    public function actionAjaxBusquedaToma($q)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        
        if (strlen($q) < 2) return ['html' => ''];

        $productos = Producto::find()
            ->where(['like', 'nombre', $q])
            ->orWhere(['like', 'codigo_interno', $q])
            ->limit(10)
            ->all();

        $html = $this->renderPartial('_search_results_table', [
            'productos' => $productos,
            'tomaIds' => Yii::$app->session->get('toma_fisica')['ids'] ?? []
        ]);

        return ['html' => $html];
    }

    /**
     * AJAX: Agregar producto a la lista de trabajo (abajo)
     */
    public function actionAjaxAgregarToma()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $id = Yii::$app->request->post('id');
        $session = Yii::$app->session;
        $toma = $session->get('toma_fisica', ['ids' => [], 'procesados' => [], 'conteos' => []]);
        
        if ($id && !in_array($id, $toma['ids'])) {
            $toma['ids'][] = (int)$id;
            $toma['conteos'][(int)$id] = ''; // Forzamos que el valor inicial sea vacío
            $session->set('toma_fisica', $toma);
        }
        
        return ['success' => true];
    }

    /**
     * AJAX: Guardar conteo temporal en la sesión
     */
    public function actionAjaxGuardarConteo()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $id = Yii::$app->request->post('id');
        $cantidad = Yii::$app->request->post('cantidad');
        
        $session = Yii::$app->session;
        $toma = $session->get('toma_fisica', ['ids' => [], 'procesados' => [], 'conteos' => []]);
        
        if ($id) {
            if ($cantidad === '' || $cantidad === null) {
                unset($toma['conteos'][$id]);
            } else {
                $toma['conteos'][$id] = $cantidad;
            }
            $session->set('toma_fisica', $toma);
        }
        
        return ['success' => true];
    }

    /**
     * AJAX: Quitar producto de la lista
     */
    public function actionAjaxQuitarToma()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $id = Yii::$app->request->post('id');
        $session = Yii::$app->session;
        $toma = $session->get('toma_fisica');
        
        if ($id && ($key = array_search($id, $toma['ids'])) !== false) {
            unset($toma['ids'][$key]);
            
            // Si el usuario confirma quitar uno procesado, lo quitamos de ambos lados
            if (isset($toma['procesados'][$id])) {
                unset($toma['procesados'][$id]);
            }
            
            $session->set('toma_fisica', $toma);
        }
        
        return ['success' => true];
    }

    /**
     * AJAX: Limpiar toda la toma física
     */
    public function actionAjaxLimpiarToma()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->session->remove('toma_fisica');
        return ['success' => true];
    }

    /**
     * AJAX: Validar contraseña del usuario actual
     */
    public function actionAjaxValidarClave()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $password = Yii::$app->request->post('password');
        $user = Yii::$app->user->identity;
        return ['valid' => $user ? $user->validatePassword($password) : false];
    }

    /**
     * Genera un reporte PDF de los productos actualmente en la lista de trabajo.
     */
    public function actionExportarInventarioPdf()
    {
        $session = Yii::$app->session;
        $toma = $session->get('toma_fisica', ['ids' => [], 'conteos' => []]);
        $ids = $toma['ids'] ?? [];
        $conteos = $toma['conteos'] ?? [];

        // Traer productos que se contaron O que el sistema dice que tienen stock (pero no se contaron)
        $productos = Producto::find()
            ->where(['id' => $ids])
            ->orWhere(['>', 'stock_total', 0])
            ->orderBy(['nombre' => SORT_ASC])
            ->all();
        
        if (empty($productos)) {
             return "No hay productos en su lista de trabajo para generar la hoja.";
        }

        $html = $this->renderPartial('_pdf_inventario_fisico', [
            'productos' => $productos,
            'conteos' => $conteos
        ]);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'tempDir' => Yii::getAlias('@runtime/mpdf'),
        ]);

        $mpdf->SetTitle('Conteo físico - Punto de venta');
        
        $nombreGenerador = Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos;
        $mpdf->SetFooter('Inventario realizado por: ' . Html::encode($nombreGenerador) . ' | Fecha: {DATE j/m/Y H:i} | Página {PAGENO}');

        $mpdf->WriteHTML($html);
        
        $content = $mpdf->Output('', 'S');
        return Yii::$app->response->sendContentAsFile($content, 'Conteo_Fisico_' . date('Ymd') . '.pdf', [
            'mimeType' => 'application/pdf',
            'inline' => false
        ]);
    }

    /**
     * Genera el PDF de una sesión de conteo físico guardada en BD.
     * @param int $id ID de conteo_fisico_sesion
     */
    public function actionExportarPdfConteo($id)
    {
        $sesion = ConteoFisicoSesion::findOne($id);
        if (!$sesion) {
            throw new NotFoundHttpException('Sesión de conteo no encontrada.');
        }

        $detalles = ConteoFisicoDetalle::find()
            ->where(['sesion_id' => $id])
            ->orderBy(['nombre' => SORT_ASC])
            ->all();

        $html = $this->renderPartial('_pdf_conteo_historico', [
            'sesion'   => $sesion,
            'detalles' => $detalles,
        ]);

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_left'   => 15,
            'margin_right'  => 15,
            'margin_top'    => 15,
            'margin_bottom' => 15,
            'tempDir'       => Yii::getAlias('@runtime/mpdf'),
        ]);

        $mpdf->SetTitle('Hoja de Conteo físico - Punto de venta');
        $responsable = $sesion->usuario->nombre_completo;
        $mpdf->SetFooter('Conteo realizado por: ' . Html::encode($responsable) . ' | ' . date('d/m/Y', strtotime($sesion->fecha)) . ' | Página {PAGENO}');
        $mpdf->WriteHTML($html);

        $content = $mpdf->Output('', 'S');
        return Yii::$app->response->sendContentAsFile($content, 'Conteo_Fisico_' . date('Ymd', strtotime($sesion->fecha)) . '.pdf', [
            'mimeType' => 'application/pdf',
            'inline'   => false,
        ]);
    }

    /**
     * AJAX: Procesar el ajuste masivo de los productos seleccionados
     */
    public function actionAjaxProcesarMasivo()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $params = Yii::$app->request->post();

        // Verificar contraseña: Se requiere para ajustes masivos o si se envía expresamente.
        // Si no se envía contraseña, solo permitimos procesar si es un solo ítem (guardado rápido por fila).
        $user = Yii::$app->user->identity;
        $ajustes = $params['ajustes'] ?? [];
        $isSingle = count($ajustes) === 1;
        $passwordProvided = !empty($params['password']);

        if (!$passwordProvided && !$isSingle) {
             return ['success' => false, 'message' => 'Se requiere contraseña para procesar múltiples cambios.'];
        }

        if ($passwordProvided && !$user->validatePassword($params['password'])) {
            return ['success' => false, 'message' => 'Contraseña incorrecta. Autorización denegada.'];
        }
        $procesados = 0;
        $errores = [];

        foreach ($ajustes as $item) {
            $producto = Producto::findOne($item['producto_id']);
            if (!$producto) continue;

            $diferencia = $item['cantidad_nueva'] - $producto->stock_total;
            
            if ($diferencia == 0) {
                // No hay ajuste de stock, pero lo marcamos como auditado/procesado
                $session = Yii::$app->session;
                $toma = $session->get('toma_fisica');
                $toma['procesados'][$item['producto_id']] = true;
                $session->set('toma_fisica', $toma);
                $procesados++;
                continue;
            }

            $referenciaData = [
                'motivo' => $item['motivo'] ?: 'AJUSTE MASIVO / TOMA FÍSICA',
                'tipo_documento' => 'AJUSTE',
                'referencia_id' => null
            ];

            if ($diferencia > 0) {
                // Entrada (usando lote genérico o el último)
                $res = InventarioService::registrarIngreso(
                    $producto->id,
                    abs($diferencia),
                    ['codigo_lote' => 'AJUSTE-' . date('Ymd'), 'fecha_vencimiento' => date('Y-m-d', strtotime('+2 years')), 'precio_compra' => $producto->precio_compra],
                    \common\models\Usuario::getLoggedId(),
                    $referenciaData
                );
            } else {
                // Salida
                $res = InventarioService::descontarStock(
                    $producto->id,
                    abs($diferencia),
                    \common\models\Usuario::getLoggedId(),
                    $referenciaData
                );
            }

            if ($res['success']) {
                $procesados++;
                // Marcar como procesado en la sesión
                $session = Yii::$app->session;
                $toma = $session->get('toma_fisica');
                $toma['procesados'][$item['producto_id']] = true;
                
                // Si estamos procesando más de uno o la petición vino de "Guardar Todo", marcamos como finalizado
                if (count($ajustes) > 1 || Yii::$app->request->post('finalizar')) {
                    $toma['finalizado'] = true;
                }
                
                $session->set('toma_fisica', $toma);
            } else {
                $errores[] = "Error en {$producto->nombre}: " . ($res['message'] ?? 'Desconocido');
            }
        }

        // --- Persistir snapshot en BD si se está finalizando ---
        if (Yii::$app->request->post('finalizar')) {
            $session = Yii::$app->session;
            $toma = $session->get('toma_fisica', []);
            $conteosSesion = $toma['conteos'] ?? [];
            $ids = $toma['ids'] ?? [];
            $originalStocks = $toma['original_stocks'] ?? [];

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $sesion = new ConteoFisicoSesion();
                $sesion->fecha      = date('Y-m-d H:i:s');
                $sesion->usuario_id = \common\models\Usuario::getLoggedId();
                $sesion->total_items = count($ids);
                if (!$sesion->save(false)) {
                    throw new \Exception("No se pudo guardar la sesión de conteo físico.");
                }

                foreach ($ids as $pid) {
                    $producto = Producto::findOne($pid);
                    if (!$producto) continue;
                    $conteoReal   = (isset($conteosSesion[$pid]) && $conteosSesion[$pid] !== '') ? (float)$conteosSesion[$pid] : (float)$producto->stock_total;
                    $stockSistema = isset($originalStocks[$pid]) ? (float)$originalStocks[$pid] : (float)$producto->stock_total;
                    
                    $detalle = new ConteoFisicoDetalle();
                    $detalle->sesion_id     = $sesion->id;
                    $detalle->producto_id   = $pid;
                    $detalle->nombre        = $producto->nombre;
                    $detalle->codigo_barras = $producto->codigo_barras;
                    $detalle->stock_sistema = $stockSistema;
                    $detalle->conteo_real   = $conteoReal;
                    $detalle->diferencia    = $conteoReal - $stockSistema;
                    if (!$detalle->save(false)) {
                        throw new \Exception("No se pudo guardar el detalle para el producto: " . $producto->nombre);
                    }
                }

                $transaction->commit();
            } catch (\Exception $e) {
                if (isset($transaction) && $transaction->isActive) {
                    $transaction->rollBack();
                }
                return [
                    'success' => false,
                    'message' => 'Error al guardar el conteo en la base de datos: ' . $e->getMessage()
                ];
            }

            // Marcar como finalizado en la sesión
            $toma['finalizado'] = true;
            $session->set('toma_fisica', $toma);
        }

        $message = "Se procesaron $procesados ajustes correctamente.";
        if (Yii::$app->request->post('finalizar')) {
            $message = "El inventario ha sido finalizado con éxito.";
        }

        return [
            'success'   => true,
            'message'   => $message,
            'errores'   => $errores
        ];
    }

    /**
     * Muestra la vista de detalle de un producto.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $params = Yii::$app->request->get();
        $desde = $params['desde'] ?? null;
        $hasta = $params['hasta'] ?? null;
        $tipo_fec = $params['tipo_fec'] ?? 'venc'; // 'venc' o 'ing'

        // Consulta de Kardex
        $queryKardex = \common\models\MovimientoInventario::find()
            ->where(['producto_id' => $id])
            ->orderBy(['id' => SORT_DESC]);
            
        if (!empty($desde)) $queryKardex->andWhere(['>=', 'fecha', $desde . ' 00:00:00']);
        if (!empty($hasta)) $queryKardex->andWhere(['<=', 'fecha', $hasta . ' 23:59:59']);
        
        $movimientos = $queryKardex->limit(20)->all();

        // Consulta de Lotes
        $queryLotes = \common\models\LoteProducto::find()
            ->where(['producto_id' => $id])
            ->orderBy(['fecha_vencimiento' => SORT_ASC]);
            
        if (!empty($desde) || !empty($hasta)) {
            if ($tipo_fec === 'ing') {
                // Filtrar por fecha de primer ingreso (Movimientos)
                $loteIds = \common\models\MovimientoInventario::find()
                    ->select('lote_id')
                    ->where(['producto_id' => $id, 'tipo' => 'ENTRADA'])
                    ->andFilterWhere(['>=', 'fecha', $desde ? $desde . ' 00:00:00' : null])
                    ->andFilterWhere(['<=', 'fecha', $hasta ? $hasta . ' 23:59:59' : null])
                    ->column();
                $queryLotes->andWhere(['id' => $loteIds]);
            } else {
                // Filtrar por vencimiento
                if (!empty($desde)) $queryLotes->andWhere(['>=', 'fecha_vencimiento', $desde]);
                if (!empty($hasta)) $queryLotes->andWhere(['<=', 'fecha_vencimiento', $hasta]);
            }
        }
        
        $lotes = $queryLotes->all();

        return $this->render('view', [
            'model' => $model,
            'movimientos' => $movimientos,
            'lotes' => $lotes,
            'desde' => $desde,
            'hasta' => $hasta,
            'tipo_fec' => $tipo_fec
        ]);
    }

    /**
     * Creates a new Producto model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Producto();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $image = UploadedFile::getInstance($model, 'imagen_url');
                if ($image) {
                    $filePath = $this->saveValidatedProductImage($image);
                    if ($filePath !== null) {
                        $model->imagen_url = $filePath;
                    }
                }
                
                if ($model->save()) {
                    return $this->redirect(['view', 'id' => $model->id]);
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Alta rápida vía AJAX para productos con soporte de imagen
     */
    public function actionCreateAjax()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $model = new Producto();

        if ($model->load(Yii::$app->request->post())) {
            $image = UploadedFile::getInstance($model, 'imagen_url');
            if ($image) {
                $filePath = $this->saveValidatedProductImage($image);
                if ($filePath !== null) {
                    $model->imagen_url = $filePath;
                }
            }
            
            if ($model->save()) {
                return [
                    'success' => true,
                    'id' => $model->id,
                    'nombre' => $model->nombre,
                    'marca_nombre' => $model->marca ? $model->marca->nombre : '',
                    'costo' => $model->precio_compra,
                ];
            }
        }

        return [
            'success' => false,
            'errors' => $model->getErrorSummary(true)
        ];
    }

    /**
     * Updates an existing Producto model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldImage = $model->imagen_url;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $image = UploadedFile::getInstance($model, 'imagen_url');
            if ($image) {
                $filePath = $this->saveValidatedProductImage($image);
                $model->imagen_url = $filePath !== null ? $filePath : $oldImage;
            } else {
                $model->imagen_url = $oldImage;
            }

            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Valida tipo MIME real, extensión y tamaño antes de guardar la imagen con nombre aleatorio.
     */
    protected function saveValidatedProductImage(UploadedFile $image): ?string
    {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        $ext = strtolower($image->extension);

        if (!in_array($ext, $allowedExt, true)) {
            return null;
        }
        if ($image->size <= 0 || $image->size > 2 * 1024 * 1024) {
            return null;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($image->tempName);
        if (!in_array($detectedMime, $allowedMime, true)) {
            return null;
        }

        $uploadDir = Yii::getAlias('@webroot/uploads/productos');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileName = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $relativePath = 'uploads/productos/' . $fileName;
        if ($image->saveAs($uploadDir . '/' . $fileName)) {
            return $relativePath;
        }
        return null;
    }

    /**
     * Deletes an existing Producto model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        $hasSales = \common\models\VentaDetalle::find()->where(['producto_id' => $id])->exists();
        $hasPurchases = \common\models\CompraDetalle::find()->where(['producto_id' => $id])->exists();
        $hasLotes = \common\models\LoteProducto::find()->where(['producto_id' => $id])->exists();

        if ($hasSales || $hasPurchases || $hasLotes) {
            Yii::$app->session->setFlash('danger', 'No se puede eliminar el producto "' . Html::encode($model->nombre) . '" porque tiene historial de ventas, compras o existencias registradas. Considere desactivarlo en su lugar.');
            return $this->redirect(['view', 'id' => $id]);
        }

        $model->delete();
        Yii::$app->session->setFlash('success', 'El producto ha sido eliminado correctamente.');

        return $this->redirect(['index']);
    }

    /**
     * Alterna el estado activo/inactivo de un producto de forma segura.
     * @param int $id ID
     * @return \yii\web\Response
     */
    public function actionToggleActivo($id)
    {
        if (Yii::$app->request->isPost) {
            $model = $this->findModel($id);
            $model->activo = $model->activo ? 0 : 1;
            if ($model->save(false)) {
                $status = $model->activo ? 'activado' : 'desactivado';
                Yii::$app->session->setFlash('success', 'El producto "' . Html::encode($model->nombre) . '" ha sido ' . $status . ' correctamente.');
            } else {
                Yii::$app->session->setFlash('danger', 'Ocurrió un error al cambiar el estado del producto.');
            }
        }
        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Cambia el estado de un lote (Bloquear o Dar de baja) con verificación de contraseña.
     */
    public function actionAjaxCambiarEstadoLote()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $params = Yii::$app->request->post();

        if (!isset($params['lote_id'], $params['nuevo_estado'], $params['password'])) {
            return ['success' => false, 'message' => 'Datos incompletos.'];
        }

        // Verificar contraseña
        $user = Yii::$app->user->identity;
        if (!$user->validatePassword($params['password'])) {
            return ['success' => false, 'message' => 'Contraseña incorrecta.'];
        }

        $lote = \common\models\LoteProducto::findOne($params['lote_id']);
        if (!$lote) return ['success' => false, 'message' => 'Lote no encontrado.'];

        $estadoAnterior = $lote->estado;
        $nuevoEstado = $params['nuevo_estado']; // 'BLOQUEADO' o 'BAJA' (VENCIDO/MERMA)
        $motivo = $params['motivo'] ?? 'CAMBIO DE ESTADO MANUAL';

        // Si es BAJA, descontamos el stock y registramos movimiento
        if ($nuevoEstado === 'BAJA') {
            $cantidadBaja = $lote->stock_actual;
            if ($cantidadBaja > 0) {
                $referenciaData = [
                    'motivo' => !empty($params['motivo']) ? $params['motivo'] : 'BAJA MANUAL DE LOTE',
                    'tipo_documento' => 'BAJA',
                    'referencia_id' => $lote->id
                ];
                $res = InventarioService::descontarStock($lote->producto_id, $cantidadBaja, \common\models\Usuario::getLoggedId(), $referenciaData);
                if (!$res['success']) return $res;
            }
            $lote->estado = 'BLOQUEADO';
            $lote->stock_actual = 0;
        } else {
            $lote->estado = $nuevoEstado; // Ej: BLOQUEADO
        }

        if ($lote->save()) {
            return ['success' => true, 'message' => 'Estado actualizado correctamente.'];
        }

        return ['success' => false, 'message' => 'No se pudo actualizar el estado.'];
    }

    /**
     * Procesa el ingreso de stock mediante AJAX.
     */
    public function actionAjaxIngreso()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $params = Yii::$app->request->post();

        if (!isset($params['producto_id'], $params['cantidad'], $params['codigo_lote'], $params['password'])) {
            return ['success' => false, 'message' => 'Datos incompletos. Se requiere contraseña.'];
        }

        // Verificar contraseña
        $user = Yii::$app->user->identity;
        if (!$user->validatePassword($params['password'])) {
            return ['success' => false, 'message' => 'Contraseña incorrecta. Autorización denegada.'];
        }

        $loteData = [
            'codigo_lote' => $params['codigo_lote'],
            'fecha_vencimiento' => $params['fecha_vencimiento'],
            'precio_compra' => $params['precio_compra']
        ];

        $referenciaData = [
            'motivo' => $params['motivo'] ?? 'COMPRA',
            'tipo_documento' => $params['tipo_documento'] ?? 'FACTURA',
            'referencia_id' => $params['referencia_id'] ?? null
        ];

        return InventarioService::registrarIngreso(
            $params['producto_id'],
            $params['cantidad'],
            $loteData,
            \common\models\Usuario::getLoggedId(),
            $referenciaData
        );
    }

    /**
     * Procesa el ajuste manual de inventario mediante AJAX.
     */
    public function actionAjaxAjuste()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $params = Yii::$app->request->post();

        if (!isset($params['producto_id'], $params['cantidad'], $params['tipo_ajuste'], $params['password'])) {
            return ['success' => false, 'message' => 'Datos incompletos. Se requiere contraseña.'];
        }

        // Verificar contraseña del usuario actual
        $user = Yii::$app->user->identity;
        if (!$user->validatePassword($params['password'])) {
            return ['success' => false, 'message' => 'Contraseña incorrecta. No tiene permisos para realizar este ajuste.'];
        }

        $referenciaData = [
            'motivo' => $params['motivo'] ?? 'AJUSTE MANUAL',
            'tipo_documento' => 'AJUSTE',
            'referencia_id' => null
        ];

        if ($params['tipo_ajuste'] === 'ENTRADA') {
            // Nota: En ajuste de entrada se asume lote existente o se requiere data de lote.
            // Para simplificar el ajuste manual sobre lote existente:
            return InventarioService::registrarIngreso(
                $params['producto_id'],
                $params['cantidad'],
                ['codigo_lote' => $params['codigo_lote'], 'fecha_vencimiento' => $params['fecha_vencimiento'], 'precio_compra' => $params['precio_compra']],
                \common\models\Usuario::getLoggedId(),
                $referenciaData
            );
        } else {
            return InventarioService::descontarStock(
                $params['producto_id'],
                $params['cantidad'],
                \common\models\Usuario::getLoggedId(),
                $referenciaData
            );
        }
    }

    /**
     * Finds the Producto model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Producto the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Producto::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Obtener formulario para Modal
     */
    public function actionGetForm()
    {
        $model = new Producto();
        $model->loadDefaultValues();
        return $this->renderAjax('create', [
            'model' => $model,
        ]);
    }
}
