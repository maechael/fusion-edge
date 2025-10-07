<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Laravel Mail')</title>
    <link rel="icon" type="image/x-icon" href="<?php echo url("../storage/app/public/favicon.ico"); ?>">

</head>
<body style="margin:0; padding:0; font-family: Arial, sans-serif; background:#f4f4f4;">

    <div style="text-align:center;" ><img style="max-width: 150px;" src="https://res.cloudinary.com/dlmvgu3px/image/upload/v1759451255/Glogo_vrd3bp.png"></div>
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4; padding:30px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.1);">
                    
                    <!-- Header -->
                    <tr>
                        <td bgcolor="#000" style="padding:20px; border-radius:8px 8px 0 0; color:#fff; text-align:center;">
                            <h1 style="margin:0;">@yield('header', 'Laravel Mail')</h1>
                        </td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td style="padding:30px; color:#333; font-size:16px; line-height:1.5;">
                            @yield('content')
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td bgcolor="#f4f4f4" style="padding:15px; text-align:center; font-size:12px; color:#888; border-radius:0 0 8px 8px;">
                           © 2025. All rights reserved.
                        </td>
                    </tr>
                    
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
