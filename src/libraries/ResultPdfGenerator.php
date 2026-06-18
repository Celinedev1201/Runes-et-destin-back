<?php

use Dompdf\Dompdf;
use Dompdf\Options;

class ResultPdfGenerator
{
    public static function download(array $result, array $runes): void
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);

        $html = self::buildHtml($result, $runes);

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'tirage-runique-' . $result['id'] . '.pdf';

        $dompdf->stream($filename, [
            'Attachment' => true
        ]);

        exit;
    }

    private static function buildHtml(array $result, array $runes): string
    {
        $date = self::formatDate($result['created_at'] ?? null);
        $question = htmlspecialchars($result['question'] ?: 'Sans question');
        $category = htmlspecialchars($result['category_name'] ?? 'Non précisé');
        $drawName = htmlspecialchars($result['draw_name'] ?? 'Tirage runique');

        $runesHtml = '';

        foreach ($runes as $rune) {
            $name = htmlspecialchars($rune['nom']);
            $symbol = htmlspecialchars($rune['symbole']);
            $aettir = htmlspecialchars($rune['aettir']);
            $etat = htmlspecialchars($rune['etat']);
            $shortDescription = nl2br(htmlspecialchars($rune['description_courte']));
            $generalDescription = nl2br(htmlspecialchars($rune['description_generale']));
            $ordre = (int) $rune['ordre'];

            $runesHtml .= "
                <section class='rune-card'>
                    <div class='rune-top'>
                        <div class='symbol-box'>{$symbol}</div>

                        <div class='rune-title'>
                            <p class='position'>Rune {$ordre}</p>
                            <h2>{$name}</h2>
                            <p class='meta'>Aettir : {$aettir} · État : {$etat}</p>
                        </div>
                    </div>

                    <div class='gold-line'></div>

                    <p class='short'>{$shortDescription}</p>

                    <div class='description'>
                        {$generalDescription}
                    </div>
                </section>
            ";
        }

        return "
            <!DOCTYPE html>
            <html lang='fr'>
            <head>
                <meta charset='UTF-8'>
                <style>
                @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&display=swap');
                @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Runic&family=Playfair+Display:wght@400;600;700&display=swap');    
                
                @page {
                        margin: 24px 28px;
                    }

                    body {
                        font-family: 'Cormorant Garamond', serif;
                        background: #ffffff;
                        color: #070F24;
                        font-size: 14px;
                        line-height: 1.65;
                    }

                    .page {
                        padding: 10px;
                    }

                    .header {
                        text-align: center;
                        border: 2px solid #9A6A2F;
                        padding: 22px 18px;
                        margin-bottom: 22px;
                    }

                    .brand {
                        font-size: 30px;
                        letter-spacing: 1.5px;
                        color: #070F24;
                        margin: 0;
                    }

                    .subtitle {
                        color: #9A6A2F;
                        font-size: 16px;
                        text-transform: uppercase;
                        letter-spacing: 2px;
                        margin: 8px 0 0 0;
                    }

                    .ornament {
    font-family: 'Noto Sans Runic', 'DejaVu Sans', sans-serif;
    color: #9A6A2F;
    font-size: 18px;
    margin: 10px 0 0 0;
}

                    .info {
                        border-left: 5px solid #9A6A2F;
                        background: #FBF7F0;
                        padding: 14px 18px;
                        margin-bottom: 22px;
                    }

                    .info-table {
                        width: 100%;
                        border-collapse: collapse;
                    }

                    .info-table td {
                        padding: 4px 0;
                        vertical-align: top;
                    }

                    .label {
                        width: 95px;
                        color: #9A6A2F;
                        font-weight: bold;
                    }

                    .value {
                        color: #070F24;
                    }

                    .rune-card {
                        border: 1px solid #C8A46A;
                        padding: 16px 18px;
                        margin-bottom: 18px;
                        page-break-inside: avoid;
                    }

                    .rune-top {
                        display: table;
                        width: 100%;
                    }

                    .symbol-box {
    display: table-cell;
    width: 64px;
    height: 64px;
    text-align: center;
    vertical-align: middle;
    font-family: 'Noto Sans Runic', 'DejaVu Sans', sans-serif;
    font-size: 40px;
    color: #9A6A2F;
    border: 2px solid #9A6A2F;
    background: #FFFDF8;
}

                    .rune-title {
                        display: table-cell;
                        vertical-align: middle;
                        padding-left: 16px;
                    }

                    .position {
                        color: #9A6A2F;
                        text-transform: uppercase;
                        letter-spacing: 1.2px;
                        font-size: 10px;
                        margin: 0 0 3px 0;
                    }

                    h2 {
                        font-size: 21px;
                        color: #070F24;
                        margin: 0;
                    }

                    .meta {
                        margin: 4px 0 0 0;
                        color: #475569;
                        font-size: 11px;
                    }

                    .gold-line {
                        height: 1px;
                        background: #C8A46A;
                        margin: 13px 0;
                    }

                    .short {
                        font-weight: bold;
                        color: #070F24;
                        margin: 0 0 10px 0;
                    }

                    .description {
                        color: #1E293B;
                        text-align: justify;
                    }

                    .footer {
                        margin-top: 26px;
                        padding-top: 10px;
                        border-top: 1px solid #C8A46A;
                        text-align: center;
                        color: #64748B;
                        font-size: 14px;
                    }

                    .footer strong {
                        color: #9A6A2F;
                    }
                </style>
            </head>

            <body>
                <div class='page'>
                    <header class='header'>
                        <h1 class='brand'>Runes &amp; Destin</h1>
                        <p class='subtitle'>Compte rendu de tirage runique</p>
                        <p class='ornament'>ᚠ ✦ ᚱ ✦ ᚨ</p>
                    </header>

                    <section class='info'>
                        <table class='info-table'>
                            <tr>
                                <td class='label'>Tirage</td>
                                <td class='value'>{$drawName}</td>
                            </tr>
                            <tr>
                                <td class='label'>Domaine</td>
                                <td class='value'>{$category}</td>
                            </tr>
                            <tr>
                                <td class='label'>Question</td>
                                <td class='value'>{$question}</td>
                            </tr>
                            <tr>
                                <td class='label'>Date</td>
                                <td class='value'>{$date}</td>
                            </tr>
                        </table>
                    </section>

                    {$runesHtml}

                    <footer class='footer'>
                        Document généré automatiquement par <strong>Runes &amp; Destin</strong>.
                    </footer>
                </div>
            </body>
            </html>
        ";
    }

    private static function formatDate(?string $date): string
    {
        if (!$date) {
            return 'Date inconnue';
        }

        return date('d/m/Y', strtotime($date));
    }
}