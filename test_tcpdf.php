<?php
/**
 * Script de prueba para verificar que TCPDF funciona correctamente
 */

require_once __DIR__ . '/vendor/autoload.php';

try {
    // Crear PDF de prueba
    $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    $pdf->SetCreator('Test');
    $pdf->SetTitle('PDF de Prueba');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->AddPage();
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, '¡TCPDF funciona correctamente!', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 10, 'Fecha: ' . date('d/m/Y H:i:s'), 0, 1, 'C');
    
    // Guardar en carpeta de prueba
    $rutaPrueba = __DIR__ . '/Recursos/Entregables/test_tcpdf.pdf';
    
    // Crear directorio si no existe
    $dir = dirname($rutaPrueba);
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $pdf->Output($rutaPrueba, 'F');
    
    echo "✅ PDF de prueba creado exitosamente en: {$rutaPrueba}\n";
    echo "📁 Verifica que el archivo existe y se puede abrir.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
?>
