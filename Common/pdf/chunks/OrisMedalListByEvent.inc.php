<?php
$pdf->SetLineWidth(0.1);

$pdf->setDocUpdate($PdfData->LastUpdate);
$pdf->setPhase($PdfData->Phase);

if($PdfData->Version) {
	$pdf->setComment(trim("Vers. {$PdfData->Version} ({$PdfData->VersionDate}) {$PdfData->VersionNote}"));
}

$pdf->setOrisCode($PdfData->Code, $PdfData->Description);
$pdf->Bookmark($PdfData->IndexName, 0);

$arrMedals = array(1=>'gold','2'=>'silver','3'=>'bronze');

foreach($PdfData->rankData['events'] as $Event => $section) {
    $arrTitles = array("Medal", "Name", "NOC");
    $arrSizes = array(40, $pdf->getPageWidth()-120, array(10, 50));
	if(!$section['indEvent']) {
        $arrTitles = array("Medal", "NOC", "Name");
        $arrSizes = array(40, array(10, 40), $pdf->getPageWidth()-110);
	}
    $pdf->SetDataHeader($arrTitles, $arrSizes);
    $pdf->setEvent($section['evName']);
    $pdf->AddPage();
    $pdf->lastY += 2;
    $pdf->Bookmark($section['evName'], 1);
    foreach($arrMedals as $kMed=>$vMed) {
        if(!empty($section[$vMed])) {
            $dataRow = array(mb_convert_case($PdfData->{'Medal_'.$kMed}, MB_CASE_UPPER, "UTF-8"));
            foreach ($section[$vMed] as $kMedItem=>$item) {
                if($section['indEvent']) {
                    $dataRow[] = '';
                    $dataRow[] = '';
                    $dataRow[] = '';
                    foreach ($item['athletes'] as $kAth=>$athlete) {
                        if($kMedItem != 0) {
                            $dataRow[0] = '';
                        }
                        $dataRow[1] = $athlete['athlete'];
                        $dataRow[2] = $item['countryCode'];
                        $dataRow[3] = $item['countryName'];
                        $pdf->printDataRow($dataRow);
                    }

                } else {
                    $dataRow[] = $item['countryCode'];
                    $dataRow[] = $item['countryName'];
                    $dataRow[] = '';
                    foreach ($item['athletes'] as $kAth=>$athlete) {
                        if($kAth != 0) {
                            $dataRow[0] = '';
                            $dataRow[1] = '';
                            $dataRow[2] = '';
                        }
                        $dataRow[3] = $athlete['athlete'];
                        $pdf->printDataRow($dataRow);
                    }
                }

            }
        }
        $pdf->lastY += 3;
    }
}

