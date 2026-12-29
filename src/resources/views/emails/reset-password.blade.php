<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="dark">
    <meta name="supported-color-schemes" content="dark">
    <title>Redefina sua senha no Animedoro</title>
    <style>
        @media only screen and (max-width: 620px) {
            .email-shell { padding: 20px 12px 28px !important; }
            .email-card { padding: 26px 20px !important; border-radius: 20px !important; }
            .email-title { font-size: 26px !important; line-height: 32px !important; }
            .email-brand-name { font-size: 24px !important; }
            .email-button-link { display: block !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#080B1B;color:#F7F0E6;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
    <div style="display:none;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
        Crie uma nova senha para voltar ao foco no Animedoro. O link expira em {{ $expiresInMinutes }} minutos.&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#080B1B" style="background-color:#080B1B;">
        <tr>
            <td align="center" class="email-shell" style="padding:24px 12px 28px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">
                    {{-- Marca --}}
                    <tr>
                        <td style="padding:0 4px 18px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="56" valign="middle" style="width:56px;">
                                        <img src="{{ $message->embed(public_path('images/tomate-mistico.png')) }}"
                                             width="52" height="52" alt="Tomate Místico"
                                             style="display:block;width:52px;height:52px;border:0;outline:none;text-decoration:none;">
                                    </td>
                                    <td valign="middle" style="padding-left:12px;">
                                        <p class="email-brand-name" style="margin:0;font-size:28px;line-height:32px;font-weight:800;letter-spacing:-0.5px;color:#F7F0E6;">Animedoro</p>
                                        <p style="margin:2px 0 0;font-size:10px;line-height:14px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:#56D686;">Foco em blocos &middot; Anime como recompensa</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Card principal --}}
                    <tr>
                        <td class="email-card" bgcolor="#131B43" style="background-color:#131B43;border:1px solid #2B376B;border-radius:24px;padding:30px 34px 28px;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td>
                                        <span style="display:inline-block;padding:5px 11px;border-radius:999px;background-color:#3A2A10;color:#FFC43D;font-size:10px;line-height:14px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;">Redefinição de senha</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top:16px;">
                                        <h1 class="email-title" style="margin:0;font-size:30px;line-height:36px;font-weight:800;letter-spacing:-0.6px;color:#F7F0E6;">Redefina sua senha, {{ $name }}.</h1>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top:14px;">
                                        <p style="margin:0;font-size:15px;line-height:24px;color:#B8BFDD;">Recebemos um pedido para redefinir a senha da sua conta no Animedoro. Se foi você, crie uma nova senha pelo botão abaixo e volte a transformar blocos de foco em episódios de anime.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top:26px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td align="center" bgcolor="#FFC43D" style="border-radius:999px;">
                                                    <a href="{{ $resetUrl }}" target="_blank" class="email-button-link" style="display:inline-block;padding:15px 30px;border-radius:999px;background-color:#FFC43D;color:#0A0D1E;font-size:15px;line-height:20px;font-weight:700;text-decoration:none;text-align:center;">Criar nova senha &nbsp;&#8594;</a>
                                                </td>
                                            </tr>
                                        </table>
                                        <p style="margin:12px 0 0;font-size:12px;line-height:18px;color:#8F97BC;">O link é válido por {{ $expiresInMinutes }} minutos e só pode ser usado uma vez.</p>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:22px;">
                                <tr>
                                    <td height="1" bgcolor="#27325F" style="height:1px;background-color:#27325F;font-size:1px;line-height:1px;">&nbsp;</td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px;">
                                <tr>
                                    <td>
                                        <p style="margin:0;font-size:10px;line-height:14px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:#56D686;">Não reconhece este pedido?</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top:12px;">
                                        <p style="margin:0;font-size:14px;line-height:21px;color:#B8BFDD;">Se você não pediu para redefinir a senha, ignore este e-mail. Sua senha atual continua valendo e sua conta permanece segura.</p>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:20px;">
                                <tr>
                                    <td bgcolor="#0D1435" style="background-color:#0D1435;border:1px solid #27325F;border-radius:16px;padding:14px 16px;">
                                        <p style="margin:0 0 6px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:0.6px;text-transform:uppercase;color:#8F97BC;">Botão não funcionou?</p>
                                        <p style="margin:0;font-size:12px;line-height:18px;color:#8F97BC;">Copie e cole este link no navegador:</p>
                                        <p style="margin:6px 0 0;font-size:12px;line-height:18px;word-break:break-all;"><a href="{{ $resetUrl }}" target="_blank" style="color:#56D686;text-decoration:underline;">{{ $resetUrl }}</a></p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Rodapé --}}
                    <tr>
                        <td style="padding:16px 12px 0;text-align:center;">
                            <p style="margin:0;font-size:12px;line-height:19px;color:#8F97BC;">Você recebeu este e-mail porque alguém solicitou a redefinição de senha da sua conta no Animedoro.<br>Se não foi você, pode ignorar esta mensagem com segurança.</p>
                            <p style="margin:8px 0 0;font-size:11px;line-height:16px;color:#626B90;">Animedoro &middot; Foco em blocos, anime como recompensa.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
