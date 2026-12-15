<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . '/core/Controller.php';

$fpdf = __DIR__ . '/fpdf/fpdf.php';
if (!is_file($fpdf)) {
    error_log('Plugin de facturas incompleto: falta la biblioteca FPDF.');
    http_response_code(503);
    exit('El plugin de facturas está incompleto. Contacta con el administrador.');
}
require_once $fpdf;

require_once ROOT_PATH . '/src/Models/Venta.php';
require_once ROOT_PATH . '/src/Models/Socio.php';
require_once ROOT_PATH . '/src/Models/Configuracion.php';

class FacturaPDF extends FPDF {
    protected function _putcatalog() {
        parent::_putcatalog();
        $this->_put('/Lang (' . Idioma::actual() . ')');
    }
}

class FacturaController extends Controller {
   // ... El resto de la lógica interna de tu FPDF e inyección de datos de MariaDB queda exactamente igual abajo ...


    /**
     * Genera la previsualización del PDF A4 utilizando estrictamente las fuentes internas del binario
     */
    public function generarA4() {
        if (ob_get_length()) ob_clean(); 

        if (!extension_loaded('mbstring')) {
            error_log('Factura PDF: falta la extensión PHP mbstring.');
            http_response_code(500);
            die(htmlspecialchars(Idioma::texto('factura_error_dependencia'), ENT_QUOTES, 'UTF-8'));
        }

        $idVenta = intval($_GET['id'] ?? 0);
        
        $db = Database::getConnection();
        $sql = "SELECT v.*, s.nombre, s.apellidos, s.card_id, p.producto, p.pvp as precio_unitario, c.servicio_id
                FROM ventas v
                INNER JOIN socios s ON v.socio_id = s.id_socio
                INNER JOIN productos p ON v.producto_id = p.id_producto
                INNER JOIN categorias c ON p.categoria_id = c.id_categoria
                WHERE v.id_venta = :id LIMIT 1";
                
        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => $idVenta]);
        $venta = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$venta) {
            http_response_code(404);
            die(htmlspecialchars(Idioma::texto('factura_error'), ENT_QUOTES, 'UTF-8'));
        }

        $codificar = static function (string $texto): string {
            if (!mb_check_encoding($texto, 'UTF-8')) {
                throw new DomainException('El texto del PDF no es UTF-8 válido.');
            }
            $resultado = mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
            if (mb_convert_encoding($resultado, 'UTF-8', 'Windows-1252') !== $texto) {
                throw new DomainException('El texto del PDF contiene caracteres no admitidos por la fuente.');
            }
            return $resultado;
        };
        try {
            $claves = ['recibo_club', 'recibo_software', 'factura_titulo', 'factura_operacion', 'tpv_fecha',
                'factura_datos', 'soc_socio', 'tpv_identificacion', 'tpv_no_aportado', 'factura_tipo',
                'factura_concepto', 'factura_precio', 'factura_cantidad', 'factura_total', 'factura_neto',
                'factura_iva', 'factura_pie1', 'factura_pie2', 'unidad_abreviada'];
            $textos = [];
            foreach ($claves as $clave) {
                $textos[$clave] = $codificar(Idioma::texto($clave));
            }
            $nombre = $codificar($venta['nombre'] . ' ' . $venta['apellidos']);
            $identificacion = $codificar($venta['card_id'] ?? Idioma::texto('tpv_no_aportado'));
            $producto = $codificar($venta['producto']);
        } catch (DomainException $error) {
            error_log('Factura PDF: ' . $error->getMessage());
            http_response_code(422);
            die(htmlspecialchars(Idioma::texto('factura_error_caracteres'), ENT_QUOTES, 'UTF-8'));
        }

        // ====================================================================
        // CONSTRUCCIÓN DE LA PLANTILLA CON FUENTES NATIVAS EN MAYÚSCULAS
        // ====================================================================
        $pdf = new FacturaPDF('P', 'mm', 'A4');
        $pdf->SetTitle(Idioma::texto('factura_titulo'), true);
        $pdf->AddPage();
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);

        // Cabecera Corporativa: Verde Forestal de GreenPower
        $pdf->SetFillColor(27, 67, 50); 
        $pdf->Rect(0, 0, 210, 40, 'F');
        
        // 🌟 CLAVE MAESTRA: Usamos 'Helvetica' (Primera letra en Mayúscula) sin estilos adicionales
        // Esto le dice a FPDF que use el recurso grabado en su código fuente sin buscar archivos en disco
        $pdf->SetFont('Helvetica', '', 22); 
        $pdf->SetTextColor(255, 193, 7); 
        $pdf->SetY(12);
        $pdf->Cell(0, 10, 'GREENPOWER CCSM', 0, 1, 'L');
        
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(240, 240, 240);
        $pdf->Cell(0, 5, $textos['recibo_club'] . ' - ' . $textos['recibo_software'], 0, 1, 'L');

        // Cuadrante de Datos de la Factura Simplificada
        $pdf->SetY(48);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->Cell(0, 6, $textos['factura_titulo'], 0, 1, 'L');
        $pdf->SetDrawColor(255, 193, 7);
        $pdf->Line(15, $pdf->GetY() + 1, 195, $pdf->GetY() + 1);
        $pdf->Ln(4);

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(90, 6, $textos['factura_operacion'] . ': #' . intval($venta['id_venta']), 0, 0, 'L');
        $pdf->Cell(90, 6, $textos['tpv_fecha'] . ': ' . Idioma::fechaHora($venta['date_add_venta']), 0, 1, 'R');
        $pdf->Ln(2);

        // Cuadro Gris: Ficha del Socio Receptor
        $pdf->SetFillColor(245, 247, 246);
        $pdf->Rect(15, $pdf->GetY(), 180, 24, 'F');
        $pdf->SetX(18);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(27, 67, 50);
        $pdf->Cell(0, 6, $textos['factura_datos'] . ':', 0, 1, 'L');
        
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetX(18);
        $pdf->Cell(90, 5, $textos['soc_socio'] . ': ' . $nombre, 0, 0, 'L');
        $pdf->Cell(90, 5, $textos['tpv_identificacion'] . ': ' . $identificacion, 0, 1, 'L');
        $pdf->SetX(18);
        $pdf->Cell(0, 5, $textos['factura_tipo'], 0, 1, 'L');
        $pdf->Ln(6);

        // Tabla de Desglose Contable: Cabeceras
        $pdf->SetFillColor(27, 67, 50);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', '', 7);
        
        $pdf->Cell(90, 8, $textos['factura_concepto'], 1, 0, 'L', true);
        $pdf->Cell(30, 8, $textos['factura_precio'], 1, 0, 'C', true);
        $pdf->Cell(30, 8, $textos['factura_cantidad'], 1, 0, 'C', true);
        $pdf->Cell(30, 8, $textos['factura_total'], 1, 1, 'R', true);

        // Contenido de la Fila del Producto
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Helvetica', '', 10);
        
        $sufijo = (intval($venta['servicio_id'] ?? 2) === 1) ? ' g' : ' ' . $textos['unidad_abreviada'];
        
        $pdf->Cell(90, 10, ' ' . $producto, 1, 0, 'L');
        $pdf->Cell(30, 10, Idioma::numero((float) $venta['precio_unitario']) . ' ' . ((intval($venta['servicio_id'] ?? 2) === 1) ? 'EUR/g' : 'EUR/' . $textos['unidad_abreviada']), 1, 0, 'C');
        $pdf->Cell(30, 10, Idioma::numero((float) $venta['cantidad']) . $sufijo, 1, 0, 'C');
        
        $pdf->Cell(30, 10, Idioma::numero((float) $venta['total']) . ' EUR', 1, 1, 'R');

        // Cuadrante Inferior: Cierre Financiero Desglosado
        $pdf->Ln(4);
        $pdf->SetX(115);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->Cell(50, 7, $textos['factura_neto'], 0, 0, 'L');
        $pdf->Cell(30, 7, Idioma::numero((float) $venta['total']) . ' EUR', 0, 1, 'R');
        
        $pdf->SetX(115);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(50, 5, $textos['factura_iva'], 0, 0, 'L');
        $pdf->Cell(30, 5, Idioma::numero(0) . ' EUR', 0, 1, 'R');

        // Pie de Factura Informativo
        $pdf->SetY(260);
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(2);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->MultiCell(0, 4, $textos['factura_pie1'], 0, 'C');
        $pdf->MultiCell(0, 4, $textos['factura_pie2'], 0, 'C');

        // Renderizamos el binario directo hacia la ventana de Firefox
        $pdf->Output('I', 'factura_simplificada_' . $venta['id_venta'] . '.pdf');
        exit;
    }
}
?>