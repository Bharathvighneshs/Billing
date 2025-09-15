<?php
include 'generate_gstr1.php'; // This generates $gstr1 JSON array

$type = $_GET['type'] ?? 'json';

if($type == 'json'){
    header('Content-Disposition: attachment; filename="gstr1.json"');
    echo json_encode($gstr1, JSON_PRETTY_PRINT);
    exit;
}
if($type == 'excel'){
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="gstr1.csv"');

    $output = fopen('php://output', 'w');

    // Header row
    fputcsv($output, ['Invoice/Credit Note', 'Date', 'Customer/Product', 'HSN', 'Qty', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Type']);

    // Sales
    foreach($gstr1['b2cs'] as $row){
        fputcsv($output, [
            $row['transaction_id'],
            $row['created_at'],
            $row['product_name'],
            $row['hsn'],
            $row['quantity'],
            $row['amount'],
            $row['cgst'],
            $row['sgst'],
            $row['igst'],
            'Sale'
        ]);
    }

    // Returns
    foreach($gstr1['cdnur'] as $row){
        fputcsv($output, [
            $row['credit_note_no'],
            $row['credit_note_date'],
            $row['product_name'],
            $row['hsn'],
            $row['quantity'],
            $row['taxable_value'],
            $row['cgst'],
            $row['sgst'],
            $row['igst'],
            'Return'
        ]);
    }

    fclose($output);
    exit;
}
if($type == 'pdf'){
    require('fpdf.php');
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',12);
    $pdf->Cell(0,10,'GSTR-1 Report',0,1,'C');

    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(30,10,'Invoice/Note',1);
    $pdf->Cell(25,10,'Date',1);
    $pdf->Cell(50,10,'Product',1);
    $pdf->Cell(20,10,'HSN',1);
    $pdf->Cell(15,10,'Qty',1);
    $pdf->Cell(20,10,'Taxable',1);
    $pdf->Cell(15,10,'CGST',1);
    $pdf->Cell(15,10,'SGST',1);
    $pdf->Cell(15,10,'IGST',1);
    $pdf->Ln();

    $pdf->SetFont('Arial','',10);
    foreach($gstr1['b2cs'] as $row){
        $pdf->Cell(30,8,$row['transaction_id'],1);
        $pdf->Cell(25,8,$row['created_at'],1);
        $pdf->Cell(50,8,$row['product_name'],1);
        $pdf->Cell(20,8,$row['hsn'],1);
        $pdf->Cell(15,8,$row['quantity'],1);
        $pdf->Cell(20,8,$row['amount'],1);
        $pdf->Cell(15,8,$row['cgst'],1);
        $pdf->Cell(15,8,$row['sgst'],1);
        $pdf->Cell(15,8,$row['igst'],1);
        $pdf->Ln();
    }

    foreach($gstr1['cdnur'] as $row){
        $pdf->Cell(30,8,$row['credit_note_no'],1);
        $pdf->Cell(25,8,$row['credit_note_date'],1);
        $pdf->Cell(50,8,$row['product_name'],1);
        $pdf->Cell(20,8,$row['hsn'],1);
        $pdf->Cell(15,8,$row['quantity'],1);
        $pdf->Cell(20,8,$row['taxable_value'],1);
        $pdf->Cell(15,8,$row['cgst'],1);
        $pdf->Cell(15,8,$row['sgst'],1);
        $pdf->Cell(15,8,$row['igst'],1);
        $pdf->Ln();
    }

    $pdf->Output('D','gstr1.pdf'); // force download
    exit;
}
