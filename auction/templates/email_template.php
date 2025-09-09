private function createEmailTemplate($title, $content) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; }
            .header { background-color: #f8f8f8; padding: 15px; text-align: center; }
            .content { padding: 20px; }
            .button { display: inline-block; padding: 10px 20px; background: #0066cc; color: white; text-decoration: none; }
            .footer { margin-top: 20px; font-size: 0.8em; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Auction System Notification</h2>
            </div>
            <div class='content'>
                <h3>$title</h3>
                <p>$content</p>
                <p><a href='https://yourauctionsite.com/auctions' class='button'>View Auction</a></p>
            </div>
            <div class='footer'>
                You received this email because you participated in this auction.
            </div>
        </div>
    </body>
    </html>
    ";
}