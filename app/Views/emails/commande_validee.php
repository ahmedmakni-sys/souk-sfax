<?php /** E-mail HTML « commande validée ». Variables : $commande, $client, $numero, $date. Styles en ligne (clients mail). */ ?>
<!doctype html>
<html lang="fr">
<body style="margin:0;padding:0;background:#F6EFE4;font-family:Arial,Helvetica,sans-serif;color:#2A211B;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6EFE4;padding:24px 0;">
    <tr><td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#FFFCF7;border-radius:14px;overflow:hidden;border:1px solid #E2D5C1;">
            <tr><td style="background:#2A211B;padding:20px 28px;color:#fff;font-family:Georgia,serif;font-size:22px;font-weight:bold;">
                Souk <span style="color:#F2B79A;font-style:italic;font-weight:normal;">Sfax</span>
            </td></tr>
            <tr><td style="padding:28px;">
                <p style="margin:0 0 12px;font-size:16px;">Bonjour <?= e($client['prenom']) ?>,</p>
                <p style="margin:0 0 20px;font-size:16px;line-height:1.5;">
                    Bonne nouvelle : votre commande <strong><?= e($numero) ?></strong> est validée et sera préparée par nos artisans.
                </p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EEF3FA;border-radius:10px;">
                    <tr><td style="padding:16px 18px;">
                        <div style="font-size:13px;color:#1E5AA8;font-weight:bold;">Livraison prévue</div>
                        <div style="font-size:20px;font-weight:bold;margin-top:4px;"><?= e($date) ?></div>
                        <div style="font-size:14px;color:#6B5D52;margin-top:6px;"><?= e($commande['adresse_livraison']) ?>, <?= e($commande['ville_livraison']) ?></div>
                    </td></tr>
                </table>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;font-size:14px;border-collapse:collapse;">
                    <?php foreach ($commande['lignes'] as $l): ?>
                        <tr>
                            <td style="padding:8px 0;border-bottom:1px solid #E2D5C1;"><?= e($l['designation']) ?> × <?= (int) $l['quantite'] ?></td>
                            <td style="padding:8px 0;border-bottom:1px solid #E2D5C1;text-align:right;white-space:nowrap;"><?= e(prix($l['montant'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td style="padding:12px 0;font-weight:bold;">Total à payer à la livraison</td>
                        <td style="padding:12px 0;font-weight:bold;text-align:right;color:#8F3F21;white-space:nowrap;"><?= e(prix($commande['montant_total'])) ?></td>
                    </tr>
                </table>
                <p style="margin:20px 0 0;font-size:14px;color:#6B5D52;line-height:1.5;">Le livreur vous appellera au <?= e($commande['telephone']) ?> avant de passer.<br>Merci pour votre confiance !</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
