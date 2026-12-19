<?php
namespace App\Services;
use Illuminate\Support\Facades\File;

class Pdf
{
    // يحوّل HTML عربي (RTL) إلى ملف PDF ويعيده كاستجابة
    public static function response(string $html, string $name, bool $download = false, $format = 'A4', int $margin = 14)
    {
        File::ensureDirectoryExists(storage_path('app/mpdf'));
        $mpdf = new \Mpdf\Mpdf([
            // XB Riyaz is bundled with mPDF and has proper Arabic shaping/RTL support.
            // Using it as the PDF default keeps invoices readable without depending on
            // a font installed on the server or an external web-font request.
            'mode' => 'utf-8', 'format' => $format, 'default_font' => 'xbriyaz',
            'margin_top' => $margin, 'margin_bottom' => $margin, 'margin_left' => $margin, 'margin_right' => $margin,
            'tempDir' => storage_path('app/mpdf'),
        ]);
        $mpdf->SetDirectionality('rtl');
        $mpdf->SetTitle($name);
        $mpdf->WriteHTML($html);
        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$name.'.pdf"',
        ]);
    }
}
