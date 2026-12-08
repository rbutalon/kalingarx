<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
    <style>
        @media only screen and (max-width: 540px) {
            .page { padding: 20px 12px !important; }
            .panel { padding: 26px 20px !important; }
            .heading { font-size: 29px !important; }
            .action { display: block !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0; background:#f8f6ef; color:#212f29;">
    <div style="display:none; max-height:0; overflow:hidden;">{{ $introLines[0] }}</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#f8f6ef">
        <tr>
            <td align="center" class="page" style="padding:40px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                       style="max-width:560px; table-layout:fixed; font-family:'Segoe UI',Arial,sans-serif;">
                    <tr>
                        <td style="padding:0 0 24px; font: bold 27px Georgia,serif; color:#214c3e;">
                            <span style="font:20px Arial,sans-serif; background:#e9eedf; border-radius:50%; padding:7px 9px;">✚</span>
                            Kalinga<i style="color:#547051;">Rx</i>
                        </td>
                    </tr>
                    <tr>
                        <td class="panel" bgcolor="#fffdf7" style="padding:36px; border:1px solid #d9ddd0; border-top:5px solid #214c3e; border-radius:14px;">
                            <h1 class="heading" style="margin:0 0 16px; color:#214c3e; font:normal 34px/1.15 Georgia,serif;">{{ $greeting }}</h1>
                            @foreach ($introLines as $line)
                                <p style="margin:0 0 16px; font-size:17px; line-height:1.6;">{{ $line }}</p>
                            @endforeach
                            <div style="padding:8px 0 24px;">
                                <a class="action" href="{{ $actionUrl }}" style="display:inline-block; background:#214c3e; border:14px solid #214c3e; border-left-width:22px; border-right-width:22px; border-radius:8px; color:#fffdf7; font-size:16px; font-weight:bold; line-height:20px; text-decoration:none;">{{ $actionText }}</a>
                            </div>
                            @foreach ($outroLines as $line)
                                <p style="margin:0 0 20px; font-size:15px; line-height:1.55; color:#53635a;">{{ $line }}</p>
                            @endforeach
                            <div style="border-top:1px solid #d9ddd0; padding-top:18px; color:#53635a; font-size:14px; line-height:1.5;">
                                If the button doesn’t work, copy this link into your browser.
                                <a href="{{ $actionUrl }}" style="display:block; margin-top:6px; color:#214c3e; overflow-wrap:anywhere; word-break:break-all;">{{ $actionUrl }}</a>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
