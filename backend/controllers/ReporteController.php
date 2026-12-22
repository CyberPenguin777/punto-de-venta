<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use common\models\Venta;
use common\models\Producto;
use common\models\LoteProducto;
use common\models\ConteoFisicoSesion;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\helpers\Html;

class ReporteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['index', 'inventario', 'generar-pdf', 'generar-excel', 'ventas', 'utilidades', 'exportar-pdf-historial', 'bajo-stock', 'proximos-vencimientos'],
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Genera un PDF de ventas del día o del turno actual.
     */
    public function actionGenerarPdf()
    {
        $usuarioId = \common\models\Usuario::getLoggedId();
        
        // Intentar encontrar la sesión de caja abierta para el turno actual
        $sesion = \common\models\SesionCaja::find()
            ->where(['usuario_id' => $usuarioId, 'estado' => 'ABIERTA'])
            ->one();

        if (!$sesion) {
            throw new \yii\web\BadRequestHttpException('No tiene un turno de caja abierto activo para generar el ticket de turno actual.');
        }

        $query = Venta::find()->where(['estado' => 'COMPLETADA']);

        // Filtrar por el inicio del turno actual
        $query->andWhere(['>=', 'fecha', $sesion->fecha_apertura])
              ->andWhere(['usuario_id' => $usuarioId]);
        $subtitulo = "Turno Actual (Desde: " . date('d/m/Y H:i', strtotime($sesion->fecha_apertura)) . ")";
        $titulo = "Ticket de Turno Actual";

        $ventas = $query->orderBy('fecha DESC')->all();

        $html = $this->renderPartial('pdf_ventas', [
            'ventas' => $ventas,
            'fecha' => date('d/m/Y'),
            'subtitulo' => $subtitulo,
            'titulo' => $titulo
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

        $mpdf->SetTitle('Reporte de ventas - Punto de venta');
        
        // El pie de página ya se define y maqueta de forma responsiva y limpia en la vista HTML (pdf_ventas.php)
        // $mpdf->SetFooter('Generado por: ' . Html::encode($nombreGenerador) . ' | Fecha: {DATE j/m/Y H:i} | Página {PAGENO}');
        
        $mpdf->WriteHTML($html);
        
        $content = $mpdf->Output('', 'S');
        return Yii::$app->response->sendContentAsFile($content, 'Reporte_Ventas_' . date('Ymd') . '.pdf', [
            'mimeType' => 'application/pdf',
            'inline' => false
        ]);
    }

    /**
     * Genera un reporte de Inventario en formato Excel (.xlsx).
     */
    public function actionGenerarExcel()
    {
        $productos = Producto::find()->where(['activo' => 1])->all();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Encabezados
        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'PRODUCTO');
        $sheet->setCellValue('C1', 'CATEGORÍA');
        $sheet->setCellValue('D1', 'PRECIO VENTA');
        $sheet->setCellValue('E1', 'STOCK TOTAL');
        $sheet->setCellValue('F1', 'ESTADO');

        // Estilo de Cabecera
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF2ECC71');
        $sheet->getStyle('A1:F1')->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE);

        $row = 2;
        foreach ($productos as $p) {
            $sheet->setCellValue('A' . $row, $p->id);
            $sheet->setCellValue('B' . $row, $p->nombre);
            $sheet->setCellValue('C' . $row, $p->categoria->nombre ?? 'N/A');
            $sheet->setCellValue('D' . $row, $p->precio_venta);
            $sheet->setCellValue('E' . $row, $p->stock_total);
            
            $estado = $p->stock_total <= $p->stock_minimo ? 'BAJO STOCK' : 'OK';
            $sheet->setCellValue('F' . $row, $estado);

            // Formato moneda
            $sheet->getStyle('D' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
            
            $row++;
        }

        // Fila de Firma / Auditoría
        $row++;
        $nombreGenerador = Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos;
        $sheet->setCellValue('A' . $row, 'REPORTE GENERADO POR: ' . strtoupper($nombreGenerador));
        $sheet->setCellValue('D' . $row, 'FECHA/HORA: ' . date('d/m/Y H:i'));
        $sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('A' . $row . ':F' . $row)->getFont()->getColor()->setARGB('FF7F8C8D');
        $sheet->mergeCells('A' . $row . ':C' . $row);

        // Auto-ajuste de columnas
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return Yii::$app->response->sendContentAsFile($content, 'Inventario_POS_' . date('Ymd') . '.xlsx', [
            'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'inline' => false
        ]);
    }

    /**
     * Dashboard principal de reportes y KPIs.
     */
    public function actionIndex()
    {
        $hoy = date('Y-m-d');
        
        // 1. KPI: Ventas de Hoy
        $ventasHoy = Venta::find()
            ->where(['>=', 'fecha', $hoy . ' 00:00:00'])
            ->andWhere(['estado' => 'COMPLETADA'])
            ->sum('total') ?: 0;

        // 2. KPI: Ventas del Turno Actual (Sesión de Caja)
        $usuarioId = Yii::$app->user->id;
        $sesion = \common\models\SesionCaja::find()
            ->where(['usuario_id' => $usuarioId, 'estado' => 'ABIERTA'])
            ->one();
        
        $ventasTurno = 0;
        if ($sesion) {
            $ventasTurno = Venta::find()
                ->where(['>=', 'fecha', $sesion->fecha_apertura])
                ->andWhere(['usuario_id' => $usuarioId])
                ->andWhere(['estado' => 'COMPLETADA'])
                ->sum('total') ?: 0;
        }

        // 3. KPI: Productos Bajos en Stock
        $productosBajosStock = Producto::find()
            ->where('stock_total <= stock_minimo')
            ->andWhere(['activo' => 1])
            ->count();

        // 4. KPI: Lotes próximos a vencer (30 días)
        $proximosVencer = LoteProducto::find()
            ->where(['between', 'fecha_vencimiento', date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))])
            ->count();

        // 5. Datos para Gráfico de Ventas (Últimos 7 días)
        $ventasSemana = (new Query())
            ->select(['DATE(fecha) as dia', 'SUM(total) as total'])
            ->from('venta')
            ->where(['>=', 'fecha', date('Y-m-d', strtotime('-7 days'))])
            ->andWhere(['estado' => 'COMPLETADA'])
            ->groupBy('dia')
            ->orderBy('dia ASC')
            ->all();

        // 6. Top 5 Productos más vendidos (del mes)
        $topProductos = (new Query())
            ->select(['p.nombre', 'SUM(vd.cantidad) as cantidad'])
            ->from('venta_detalle vd')
            ->innerJoin('producto p', 'p.id = vd.producto_id')
            ->innerJoin('venta v', 'v.id = vd.venta_id')
            ->where(['>=', 'v.fecha', date('Y-m-01')])
            ->andWhere(['v.estado' => 'COMPLETADA'])
            ->groupBy('p.id')
            ->orderBy('cantidad DESC')
            ->limit(5)
            ->all();

        return $this->render('index', [
            'ventasHoy' => $ventasHoy,
            'ventasTurno' => $ventasTurno,
            'productosBajosStock' => $productosBajosStock,
            'proximosVencer' => $proximosVencer,
            'ventasSemana' => $ventasSemana,
            'topProductos' => $topProductos
        ]);
    }

    /**
     * Reporte de Historial de Auditorías (Conteo físico).
     */
    public function actionInventario()
    {
        $fechaInicio = Yii::$app->request->get('fecha_inicio');
        $fechaFin    = Yii::$app->request->get('fecha_fin');

        $query = ConteoFisicoSesion::find()->orderBy(['fecha' => SORT_DESC]);

        if ($fechaInicio) {
            $query->andWhere(['>=', 'fecha', $fechaInicio . ' 00:00:00']);
        }
        if ($fechaFin) {
            $query->andWhere(['<=', 'fecha', $fechaFin . ' 23:59:59']);
        }

        $historial = $query->all();

        return $this->render('inventario', [
            'historial'    => $historial,
            'fechaInicio'  => $fechaInicio,
            'fechaFin'     => $fechaFin,
        ]);
    }

    /**
     * Exporta el PDF de una auditoría pasada basada en la fecha y usuario.
     */
    public function actionExportarPdfHistorial($fecha, $usuario_id)
    {
        $movimientos = \common\models\MovimientoInventario::find()
            ->where(['DATE(fecha)' => $fecha])
            ->andWhere(['usuario_id' => $usuario_id])
            ->all();

        if (empty($movimientos)) {
            Yii::$app->session->setFlash('error', 'No se encontraron registros para esta fecha.');
            return $this->redirect(['inventario']);
        }

        $html = $this->renderPartial('pdf_historial_inventario', [
            'movimientos' => $movimientos,
            'fecha' => $fecha,
            'motivo' => 'AUDITORÍA CONSOLIDADA'
        ]);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 15, 'margin_bottom' => 15,
            'tempDir' => Yii::getAlias('@runtime/mpdf'),
        ]);

        $mpdf->SetTitle('Auditoría Histórica - ' . $fecha);
        
        $nombreGenerador = Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos;
        $mpdf->SetFooter('Auditado por: ' . Html::encode($nombreGenerador) . ' | Histórico: ' . $fecha . ' | Página {PAGENO}');

        $mpdf->WriteHTML($html);
        
        $content = $mpdf->Output('', 'S');
        $fileName = 'Conteo_Fisico_' . str_replace('-', '', $fecha) . '.pdf';
        
        return Yii::$app->response->sendContentAsFile($content, $fileName, [
            'mimeType' => 'application/pdf',
            'inline' => false
        ]);
    }

    /**
     * Reporte de ventas con Filtrado.
     */
    public function actionVentas()
    {
        $fechaInicio = Yii::$app->request->get('fecha_inicio');
        $fechaFin = Yii::$app->request->get('fecha_fin');
        $usuarioId = Yii::$app->request->get('usuario_id');
        $marcaId = Yii::$app->request->get('marca_id');
        $nombreProducto = Yii::$app->request->get('nombre_producto');
        $export = Yii::$app->request->get('export');

        $query = (new Query())
            ->select([
                'v.numero_ticket',
                'v.fecha',
                'u.nombres as vendedor_nombres',
                'u.apellido_paterno as vendedor_paterno',
                'u.apellido_materno as vendedor_materno',
                'm.nombre as marca',
                'p.nombre as producto',
                'vd.cantidad',
                'vd.subtotal as total_linea'
            ])
            ->from('venta_detalle vd')
            ->innerJoin('venta v', 'v.id = vd.venta_id')
            ->innerJoin('producto p', 'p.id = vd.producto_id')
            ->innerJoin('usuario u', 'u.id = v.usuario_id')
            ->innerJoin('marca m', 'm.id = p.marca_id')
            ->where(['v.estado' => 'COMPLETADA']);

        if ($fechaInicio) {
            $query->andWhere(['>=', 'v.fecha', $fechaInicio . ' 00:00:00']);
        }
        if ($fechaFin) {
            $query->andWhere(['<=', 'v.fecha', $fechaFin . ' 23:59:59']);
        }
        if ($usuarioId) {
            $query->andWhere(['v.usuario_id' => $usuarioId]);
        }
        if ($marcaId) {
            $query->andWhere(['p.marca_id' => $marcaId]);
        }
        if ($nombreProducto) {
            $query->andWhere(['like', 'p.nombre', $nombreProducto]);
        }

        // Si no hay ningún filtro aplicado, no mostrar resultados
        if (!$fechaInicio && !$fechaFin && !$usuarioId && !$marcaId && !$nombreProducto) {
            $query->andWhere('0=1');
        }

        if ($export === 'excel') {
            return $this->exportarVentasExcel($query->all());
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
            'sort' => [
                'defaultOrder' => ['fecha' => SORT_DESC],
                'attributes' => [
                    'numero_ticket',
                    'fecha',
                    'vendedor' => [
                        'asc' => ['u.nombres' => SORT_ASC, 'u.apellido_paterno' => SORT_ASC, 'u.apellido_materno' => SORT_ASC],
                        'desc' => ['u.nombres' => SORT_DESC, 'u.apellido_paterno' => SORT_DESC, 'u.apellido_materno' => SORT_DESC],
                    ],
                    'marca',
                    'producto',
                    'cantidad',
                    'total_linea',
                ],
            ],
        ]);

        return $this->render('ventas', [
            'dataProvider' => $dataProvider,
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'usuarioId' => $usuarioId,
            'marcaId' => $marcaId,
            'nombreProducto' => $nombreProducto,
        ]);
    }

    /**
     * Reporte de Utilidad Neta por Producto.
     */
    public function actionUtilidades()
    {
        $fechaInicio = Yii::$app->request->get('fecha_inicio', date('Y-m-01'));
        $fechaFin = Yii::$app->request->get('fecha_fin', date('Y-m-t'));
        $export = Yii::$app->request->get('export');

        $query = (new Query())
            ->select([
                'p.codigo_barras',
                'p.nombre as producto',
                'SUM(vd.cantidad) as unidades_vendidas',
                'AVG(lp.precio_compra) as costo_promedio',
                'AVG(vd.precio_unitario) as precio_venta_promedio',
                'SUM(vd.subtotal - (vd.cantidad * lp.precio_compra)) as utilidad_neta'
            ])
            ->from('venta_detalle vd')
            ->innerJoin('venta v', 'v.id = vd.venta_id')
            ->innerJoin('producto p', 'p.id = vd.producto_id')
            ->innerJoin('lote_producto lp', 'lp.id = vd.lote_id')
            ->where(['v.estado' => 'COMPLETADA'])
            ->andWhere(['>=', 'v.fecha', $fechaInicio . ' 00:00:00'])
            ->andWhere(['<=', 'v.fecha', $fechaFin . ' 23:59:59'])
            ->groupBy('p.id');

        // Calcular totales globales para el periodo (Independiente de la paginación)
        $totalesQuery = (new Query())
            ->select([
                'SUM(vd.cantidad) as total_unidades',
                'SUM(vd.subtotal - (vd.cantidad * lp.precio_compra)) as total_utilidad'
            ])
            ->from('venta_detalle vd')
            ->innerJoin('venta v', 'v.id = vd.venta_id')
            ->innerJoin('lote_producto lp', 'lp.id = vd.lote_id')
            ->where(['v.estado' => 'COMPLETADA'])
            ->andWhere(['>=', 'v.fecha', $fechaInicio . ' 00:00:00'])
            ->andWhere(['<=', 'v.fecha', $fechaFin . ' 23:59:59'])
            ->one();

        $totalUnidades = $totalesQuery['total_unidades'] ?? 0;
        $totalUtilidad = $totalesQuery['total_utilidad'] ?? 0;

        if ($export === 'excel') {
            return $this->exportarUtilidadesExcel($query->all(), $totalUnidades, $totalUtilidad);
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
            'sort' => [
                'defaultOrder' => ['utilidad_neta' => SORT_DESC],
                'attributes' => ['codigo_barras', 'producto', 'unidades_vendidas', 'costo_promedio', 'precio_venta_promedio', 'utilidad_neta'],
            ],
        ]);

        return $this->render('utilidades', [
            'dataProvider' => $dataProvider,
            'fechaInicio' => $fechaInicio,
            'fechaFin' => $fechaFin,
            'totalUnidades' => $totalUnidades,
            'totalUtilidad' => $totalUtilidad,
        ]);
    }

    /**
     * Reporte de Productos con Stock Crítico (Reposición Urgente).
     */
    public function actionBajoStock()
    {
        $referrer = Yii::$app->request->referrer;
        if ($referrer && strpos($referrer, 'bajo-stock') === false) {
            Yii::$app->session->set('bajo_stock_return_url', $referrer);
        }

        $export = Yii::$app->request->get('export');
        $query = Producto::find()
            ->where(['activo' => 1])
            ->andWhere('stock_total <= stock_minimo')
            ->orderBy(['stock_total' => SORT_ASC]);

        if ($export === 'excel') {
            return $this->exportarBajoStockExcel($query->all());
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('bajo_stock', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Reporte de Lotes Próximos a Vencer (90 días).
     */
    public function actionProximosVencimientos()
    {
        $referrer = Yii::$app->request->referrer;
        if ($referrer && strpos($referrer, 'proximos-vencimientos') === false) {
            Yii::$app->session->set('proximos_vencimientos_return_url', $referrer);
        }

        $export = Yii::$app->request->get('export');
        $fechaLimite = date('Y-m-d', strtotime('+90 days'));
        
        $query = LoteProducto::find()
            ->where(['<=', 'fecha_vencimiento', $fechaLimite])
            ->andWhere(['>', 'stock_actual', 0])
            ->orderBy(['fecha_vencimiento' => SORT_ASC]);

        if ($export === 'excel') {
            return $this->exportarVencimientosExcel($query->all());
        }

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        return $this->render('proximos_vencimientos', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Funciones privadas de exportación a Excel
     */
    private function exportarVentasExcel($datos)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'TICKET');
        $sheet->setCellValue('B1', 'FECHA');
        $sheet->setCellValue('C1', 'VENDEDOR');
        $sheet->setCellValue('D1', 'MARCA');
        $sheet->setCellValue('E1', 'PRODUCTO');
        $sheet->setCellValue('F1', 'CANTIDAD');
        $sheet->setCellValue('G1', 'TOTAL LINEA');

        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF3498DB');
        $sheet->getStyle('A1:G1')->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE);

        $row = 2;
        foreach ($datos as $d) {
            $sheet->setCellValueExplicit('A' . $row, $d['numero_ticket'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $row, $d['fecha']);
            $vendedor = trim(($d['vendedor_nombres'] ?? '') . ' ' . ($d['vendedor_paterno'] ?? '') . ' ' . ($d['vendedor_materno'] ?? ''));
            $sheet->setCellValue('C' . $row, $vendedor);
            $sheet->setCellValue('D' . $row, $d['marca']);
            $sheet->setCellValue('E' . $row, $d['producto']);
            $sheet->setCellValue('F' . $row, $d['cantidad']);
            $sheet->setCellValue('G' . $row, $d['total_linea']);
            $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
            $row++;
        }

        // Fila de Firma
        $row++;
        $nombreGenerador = Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos;
        $sheet->setCellValue('A' . $row, 'VENTAS EXPORTADAS POR: ' . strtoupper($nombreGenerador));
        $sheet->setCellValue('E' . $row, 'FECHA: ' . date('d/m/Y H:i'));
        $sheet->getStyle('A' . $row . ':G' . $row)->getFont()->setBold(true)->setSize(10);
        $sheet->mergeCells('A' . $row . ':D' . $row);

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return Yii::$app->response->sendContentAsFile($content, 'VentasDetalladas_' . date('Ymd_His') . '.xlsx', [
            'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'inline' => false
        ]);
    }

    private function exportarUtilidadesExcel($datos)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'CÓDIGO BARRAS');
        $sheet->setCellValue('B1', 'PRODUCTO');
        $sheet->setCellValue('C1', 'UNIDADES VENDIDAS');
        $sheet->setCellValue('D1', 'COSTO PROMEDIO');
        $sheet->setCellValue('E1', 'PRECIO VENTA PROM.');
        $sheet->setCellValue('F1', 'UTILIDAD NETA (MARGEN)');

        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF2ECC71');
        $sheet->getStyle('A1:F1')->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE);

        $row = 2;
        foreach ($datos as $d) {
            $sheet->setCellValueExplicit('A' . $row, $d['codigo_barras'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $row, $d['producto']);
            $sheet->setCellValue('C' . $row, $d['unidades_vendidas']);
            $sheet->setCellValue('D' . $row, $d['costo_promedio']);
            $sheet->setCellValue('E' . $row, $d['precio_venta_promedio']);
            $sheet->setCellValue('F' . $row, $d['utilidad_neta']);
            
            $sheet->getStyle('D' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle('E' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
            $row++;
        }

        // Fila de Firma
        $row++;
        $nombreGenerador = Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos;
        $sheet->setCellValue('A' . $row, 'ANÁLISIS DE UTILIDAD GENERADO POR: ' . strtoupper($nombreGenerador));
        $sheet->setCellValue('D' . $row, 'FECHA: ' . date('d/m/Y H:i'));
        $sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true)->setSize(10);
        $sheet->mergeCells('A' . $row . ':C' . $row);

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return Yii::$app->response->sendContentAsFile($content, 'Utilidades_Margen_' . date('Ymd_His') . '.xlsx', [
            'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'inline' => false
        ]);
    }

    private function exportarBajoStockExcel($datos)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'CÓDIGO BARRAS');
        $sheet->setCellValue('B1', 'PRODUCTO');
        $sheet->setCellValue('C1', 'CATEGORÍA');
        $sheet->setCellValue('D1', 'MARCA');
        $sheet->setCellValue('E1', 'STOCK ACTUAL');
        $sheet->setCellValue('F1', 'STOCK MÍNIMO');
        $sheet->setCellValue('G1', 'DIFERENCIA');
        $sheet->setCellValue('H1', 'UNIDAD');

        $headerRange = 'A1:H1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFE67E22');
        $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE);

        $row = 2;
        foreach ($datos as $p) {
            $sheet->setCellValueExplicit('A' . $row, $p->codigo_barras, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $row, $p->nombre);
            $sheet->setCellValue('C' . $row, $p->categoria ? $p->categoria->nombre : 'N/A');
            $sheet->setCellValue('D' . $row, $p->marca ? $p->marca->nombre : 'N/A');
            $sheet->setCellValue('E' . $row, $p->stock_total);
            $sheet->setCellValue('F' . $row, $p->stock_minimo);
            $sheet->setCellValue('G' . $row, $p->stock_total - $p->stock_minimo);
            $sheet->setCellValue('H' . $row, $p->unidad ? $p->unidad->abreviatura : 'u');
            
            // Colorear diferencia en rojo si es crítica en el Excel
            if (($p->stock_total - $p->stock_minimo) <= 0) {
                $sheet->getStyle('G' . $row)->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED);
            }

            $row++;
        }

        // Firma
        $row++;
        $nombreGenerador = Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos;
        $sheet->setCellValue('A' . $row, 'REPORTE DE REPOSICIÓN GENERADO POR: ' . strtoupper($nombreGenerador));
        $sheet->setCellValue('E' . $row, 'FECHA: ' . date('d/m/Y H:i'));
        $sheet->getStyle('A' . $row . ':H' . $row)->getFont()->setBold(true)->setSize(10);
        $sheet->mergeCells('A' . $row . ':D' . $row);

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return Yii::$app->response->sendContentAsFile($content, 'Reposicion_Urgente_' . date('Ymd_His') . '.xlsx', [
            'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'inline' => false
        ]);
    }

    private function exportarVencimientosExcel($datos)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'CÓDIGO LOTE');
        $sheet->setCellValue('B1', 'PRODUCTO');
        $sheet->setCellValue('C1', 'MARCA');
        $sheet->setCellValue('D1', 'VENCIMIENTO');
        $sheet->setCellValue('E1', 'DÍAS RESTANTES');
        $sheet->setCellValue('F1', 'EXISTENCIAS');
        $sheet->setCellValue('G1', 'UNIDAD');

        $headerRange = 'A1:G1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFC0392B');
        $sheet->getStyle($headerRange)->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE);

        $row = 2;
        $hoy = strtotime(date('Y-m-d'));
        foreach ($datos as $l) {
            $sheet->setCellValueExplicit('A' . $row, 'L-' . $l->codigo_lote, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $row, $l->producto ? $l->producto->nombre : 'N/A');
            $sheet->setCellValue('C' . $row, $l->producto->marca ? $l->producto->marca->nombre : 'N/A');
            $sheet->setCellValue('D' . $row, date('d/m/Y', strtotime($l->fecha_vencimiento)));
            
            $dias = (strtotime($l->fecha_vencimiento) - $hoy) / 86400;
            $sheet->setCellValue('E' . $row, round($dias));
            $sheet->setCellValue('F' . $row, $l->stock_actual);
            $sheet->setCellValue('G' . $row, $l->producto->unidad ? $l->producto->unidad->abreviatura : 'u');

            if ($dias <= 30) {
                $sheet->getStyle('E' . $row)->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED);
                $sheet->getStyle('E' . $row)->getFont()->setBold(true);
            }

            $row++;
        }

        // Firma
        $row++;
        $nombreGenerador = Yii::$app->user->identity->nombres . ' ' . Yii::$app->user->identity->apellidos;
        $sheet->setCellValue('A' . $row, 'ANÁLISIS DE VENCIMIENTOS GENERADO POR: ' . strtoupper($nombreGenerador));
        $sheet->setCellValue('D' . $row, 'FECHA: ' . date('d/m/Y H:i'));
        $sheet->getStyle('A' . $row . ':G' . $row)->getFont()->setBold(true)->setSize(10);
        $sheet->mergeCells('A' . $row . ':C' . $row);

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return Yii::$app->response->sendContentAsFile($content, 'Vencimientos_Detallados_' . date('Ymd_His') . '.xlsx', [
            'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'inline' => false
        ]);
    }
}
