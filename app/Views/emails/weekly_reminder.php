<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recordatorio semanal — EnterpriseSST</title>
</head>
<body style="margin:0; padding:0; background:#F7F4EE; font-family:Inter,Arial,sans-serif; color:#1c2437;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F7F4EE; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; background:#FFFFFF; border-radius:16px; overflow:hidden;">
                    <tr>
                        <td bgcolor="#1c2437" style="background:#1c2437; padding:28px 32px; color:#FFFFFF; text-align:center;">
                            <div style="font-size:15px; font-weight:700; letter-spacing:4px;">ENTERPRISESST</div>
                            <h1 style="margin:10px 0 0; font-size:22px; line-height:1.3; color:#bd9751;">Es martes: comparte el blog de la semana</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px; line-height:1.55; font-size:15px;">
                            <p style="margin:0 0 16px;">{{name_or_hola}},</p>
                            <p style="margin:0 0 16px;">Recuerda enviar esta semana la campaña a los contactos suscritos. Lo más sencillo: comparte el último artículo del blog.</p>
                            <?php if (! empty($ultimoPost)): ?>
                                <p style="margin:0 0 16px;">Último artículo publicado: <strong><?= esc($ultimoPost['titulo']) ?></strong></p>
                            <?php endif; ?>
                            <p style="margin:24px 0; text-align:center;">
                                <a href="<?= esc($crearUrl) ?>" style="display:inline-block; background:#bd9751; color:#1c2437; text-decoration:none; padding:14px 32px; border-radius:10px; font-weight:700; font-size:16px;">Crear la campaña</a>
                            </p>
                            <p style="margin:0; color:#6B7280; font-size:13px;">Si ya la enviaste o decides saltar la semana, ignora este recordatorio.</p>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#F7F4EE" style="background:#F7F4EE; padding:18px 32px; font-size:12px; color:#6B7280; text-align:center;">
                            EnterpriseSST · Cycloid Talent SAS · Recordatorio interno del panel
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
