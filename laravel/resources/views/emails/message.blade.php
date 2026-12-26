<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#fbf8f1;font-family:Segoe UI,Helvetica,Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">
  <table role="presentation" width="100%" style="max-width:560px;background:#fff;border-radius:20px;padding:36px" cellpadding="0" cellspacing="0"><tr><td>
    <p style="margin:0 0 24px;font-weight:800;letter-spacing:.2em;color:#e8ac33">SYNKRA</p>
    <h1 style="margin:0 0 20px;font-size:24px;color:#17253c">{{ $title }}</h1>
    @foreach ($paragraphs as $paragraph)
      <p style="margin:0 0 16px;line-height:1.6;color:#2f4e7c">{{ $paragraph }}</p>
    @endforeach
    @if ($buttonLabel !== null && $buttonUrl !== null)
      <p style="margin:28px 0"><a href="{{ $buttonUrl }}" style="display:inline-block;background:#e8ac33;color:#0b1424;text-decoration:none;padding:14px 26px;border-radius:999px;font-weight:600">{{ $buttonLabel }}</a></p>
      <p style="margin:0 0 16px;font-size:13px;color:#737f90;word-break:break-all">{{ $buttonUrl }}</p>
    @endif
  </td></tr></table>
  <p style="font-size:12px;color:#939dad;margin-top:20px">Vous recevez cet e-mail à cause d’une activité sur votre compte SYNKRA.</p>
</td></tr></table>
</body>
</html>
