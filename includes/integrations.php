<?php
/**
 * External Integrations
 * Newenia Spots - Sistema de Fila Virtual
 */

/**
 * WhatsApp Integration via Twilio
 */
class WhatsAppIntegration {
    private $account_sid;
    private $auth_token;
    private $from_number;
    private $enabled = false;
    
    public function __construct() {
        // Load configuration
        $config = require_once __DIR__ . '/config.php';
        
        $this->account_sid = $config['twilio']['account_sid'] ?? '';
        $this->auth_token = $config['twilio']['auth_token'] ?? '';
        $this->from_number = $config['twilio']['from_number'] ?? '';
        $this->enabled = !empty($this->account_sid) && !empty($this->auth_token);
    }
    
    /**
     * Send WhatsApp message
     */
    public function sendMessage($to, $message) {
        if (!$this->enabled) {
            // Log for development
            error_log("[WhatsApp Simulated] To: $to, Message: $message");
            return true;
        }
        
        try {
            $client = new \Twilio\Rest\Client($this->account_sid, $this->auth_token);
            
            $message = $client->messages->create(
                "whatsapp:$to",
                [
                    'from' => "whatsapp:{$this->from_number}",
                    'body' => $message
                ]
            );
            
            // Log successful send
            $this->logMessage($to, $message->sid, 'sent');
            return true;
            
        } catch (\Exception $e) {
            error_log("WhatsApp Error: " . $e->getMessage());
            $this->logMessage($to, '', 'failed', $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send template message
     */
    public function sendTemplate($to, $template_name, $parameters = []) {
        if (!$this->enabled) {
            error_log("[WhatsApp Template Simulated] To: $to, Template: $template_name");
            return true;
        }
        
        try {
            $client = new \Twilio\Rest\Client($this->account_sid, $this->auth_token);
            
            $message = $client->messages->create(
                "whatsapp:$to",
                [
                    'from' => "whatsapp:{$this->from_number}",
                    'contentSid' => $this->getTemplateSid($template_name),
                    'contentVariables' => json_encode($parameters)
                ]
            );
            
            $this->logMessage($to, $message->sid, 'sent', $template_name);
            return true;
            
        } catch (\Exception $e) {
            error_log("WhatsApp Template Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get message status
     */
    public function getMessageStatus($message_sid) {
        if (!$this->enabled || empty($message_sid)) {
            return 'simulated';
        }
        
        try {
            $client = new \Twilio\Rest\Client($this->account_sid, $this->auth_token);
            $message = $client->messages($message_sid)->fetch();
            return $message->status;
        } catch (\Exception $e) {
            return 'unknown';
        }
    }
    
    /**
     * Log message to database
     */
    private function logMessage($to, $message_sid, $status, $error = '') {
        $data = [
            'to_number' => $to,
            'message_sid' => $message_sid,
            'status' => $status,
            'error_message' => $error,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        db_insert('whatsapp_logs', $data);
    }
    
    /**
     * Get template SID (would be configured per template)
     */
    private function getTemplateSid($template_name) {
        $templates = [
            'queue_confirmation' => 'HXxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
            'queue_start' => 'HXxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
            'queue_complete' => 'HXxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
            'queue_cancel' => 'HXxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'
        ];
        
        return $templates[$template_name] ?? '';
    }
    
    /**
     * Check if integration is enabled
     */
    public function isEnabled() {
        return $this->enabled;
    }
}

/**
 * Email Integration via SMTP
 */
class EmailIntegration {
    private $host;
    private $port;
    private $username;
    private $password;
    private $from_email;
    private $from_name;
    private $enabled = false;
    
    public function __construct() {
        // Load configuration
        $config = require_once __DIR__ . '/config.php';
        
        $this->host = $config['smtp']['host'] ?? '';
        $this->port = $config['smtp']['port'] ?? 587;
        $this->username = $config['smtp']['username'] ?? '';
        $this->password = $config['smtp']['password'] ?? '';
        $this->from_email = $config['smtp']['from_email'] ?? '';
        $this->from_name = $config['smtp']['from_name'] ?? 'Newenia Spots';
        $this->enabled = !empty($this->host) && !empty($this->username);
    }
    
    /**
     * Send email
     */
    public function sendEmail($to, $subject, $body, $attachments = []) {
        if (!$this->enabled) {
            // Log for development
            error_log("[Email Simulated] To: $to, Subject: $subject");
            return true;
        }
        
        try {
            // Create PHPMailer instance
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $this->host;
            $mail->Port = $this->port;
            $mail->SMTPAuth = true;
            $mail->Username = $this->username;
            $mail->Password = $this->password;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            
            // Recipients
            $mail->setFrom($this->from_email, $this->from_name);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->AltBody = strip_tags($body);
            
            // Attachments
            foreach ($attachments as $attachment) {
                $mail->addAttachment($attachment['path'], $attachment['name']);
            }
            
            // Send email
            $mail->send();
            
            // Log successful send
            $this->logEmail($to, $subject, 'sent');
            return true;
            
        } catch (\Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            $this->logEmail($to, $subject, 'failed', $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send template email
     */
    public function sendTemplateEmail($to, $template_name, $data = []) {
        $template = $this->getTemplate($template_name, $data);
        
        if (!$template) {
            error_log("Email template not found: $template_name");
            return false;
        }
        
        return $this->sendEmail($to, $template['subject'], $template['body']);
    }
    
    /**
     * Get email template
     */
    private function getTemplate($template_name, $data) {
        $templates = [
            'queue_confirmation' => [
                'subject' => 'Confirmación de registro - OpenClaw Spots',
                'body' => $this->renderTemplate('queue_confirmation', $data)
            ],
            'queue_start' => [
                'subject' => '¡Es tu turno! - OpenClaw Spots',
                'body' => $this->renderTemplate('queue_start', $data)
            ],
            'queue_complete' => [
                'subject' => 'Instalación completada - OpenClaw Spots',
                'body' => $this->renderTemplate('queue_complete', $data)
            ],
            'queue_cancel' => [
                'subject' => 'Cancelación de registro - OpenClaw Spots',
                'body' => $this->renderTemplate('queue_cancel', $data)
            ],
            'password_reset' => [
                'subject' => 'Restablecer contraseña - Newenia Spots',
                'body' => $this->renderTemplate('password_reset', $data)
            ],
            'welcome' => [
                'subject' => '¡Bienvenido a Newenia Spots!',
                'body' => $this->renderTemplate('welcome', $data)
            ],
            'certificate' => [
                'subject' => '¡Felicidades! Has completado el curso',
                'body' => $this->renderTemplate('certificate', $data)
            ]
        ];
        
        return $templates[$template_name] ?? null;
    }
    
    /**
     * Render template with data
     */
    private function renderTemplate($template_name, $data) {
        $template_path = __DIR__ . "/../templates/email/$template_name.html";
        
        if (file_exists($template_path)) {
            $content = file_get_contents($template_path);
            
            // Replace placeholders
            foreach ($data as $key => $value) {
                $content = str_replace("{{{$key}}}", htmlspecialchars($value), $content);
            }
            
            return $content;
        }
        
        // Fallback to simple template
        return $this->getFallbackTemplate($template_name, $data);
    }
    
    /**
     * Fallback template
     */
    private function getFallbackTemplate($template_name, $data) {
        $base_template = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>{{subject}}</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 5px 5px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Newenia Spots</h1>
                    <p>Sistema de Fila Virtual</p>
                </div>
                <div class="content">
                    {{content}}
                </div>
                <div class="footer">
                    <p>© ' . date('Y') . ' Newenia Spots. Todos los derechos reservados.</p>
                    <p>Este es un email automático, por favor no responder.</p>
                </div>
            </div>
        </body>
        </html>';
        
        $content = '';
        
        switch ($template_name) {
            case 'queue_confirmation':
                $content = "
                <h2>¡Registro exitoso!</h2>
                <p>Hola {$data['full_name']},</p>
                <p>Te has registrado exitosamente en la fila de OpenClaw Spots.</p>
                <ul>
                    <li><strong>Número de turno:</strong> {$data['queue_number']}</li>
                    <li><strong>Tiempo estimado:</strong> {$data['estimated_wait']} minutos</li>
                    <li><strong>Precio total:</strong> \${$data['total_price']} USD</li>
                </ul>
                <p>Te notificaremos cuando sea tu turno.</p>";
                break;
                
            case 'queue_start':
                $content = "
                <h2>¡Es tu turno!</h2>
                <p>Hola {$data['full_name']},</p>
                <p>Es tu turno para la instalación de OpenClaw. Por favor acércate al stand.</p>
                <p><strong>Ubicación:</strong> {$data['event_location']}</p>
                <p>¡Te esperamos!</p>";
                break;
                
            case 'queue_complete':
                $content = "
                <h2>¡Instalación completada!</h2>
                <p>Hola {$data['full_name']},</p>
                <p>Tu instalación de OpenClaw ha sido completada exitosamente.</p>
                <p>¡Gracias por participar en OpenClaw Spots!</p>
                <p>Recuerda que puedes acceder a tu dashboard educativo para continuar aprendiendo.</p>";
                break;
        }
        
        return str_replace('{{content}}', $content, $base_template);
    }
    
    /**
     * Log email to database
     */
    private function logEmail($to, $subject, $status, $error = '') {
        $data = [
            'to_email' => $to,
            'subject' => $subject,
            'status' => $status,
            'error_message' => $error,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        db_insert('email_logs', $data);
    }
    
    /**
     * Check if integration is enabled
     */
    public function isEnabled() {
        return $this->enabled;
    }
}

/**
 * QR Code Generation
 */
class QRCodeGenerator {
    private $library;
    
    public function __construct($library = 'phpqrcode') {
        $this->library = $library;
    }
    
    /**
     * Generate QR code for event
     */
    public function generateEventQR($event_id, $event_data) {
        $data = [
            'event_id' => $event_id,
            'event_name' => $event_data['event_name'],
            'event_date' => $event_data['event_date'],
            'event_location' => $event_data['event_location'],
            'registration_url' => base_url() . 'system-qr.php?event=' . $event_id,
            'timestamp' => time()
        ];
        
        $qr_data = json_encode($data);
        $filename = "event_{$event_id}_" . time() . ".png";
        $filepath = __DIR__ . "/../uploads/qr_codes/{$filename}";
        
        // Ensure directory exists
        $dir = dirname($filepath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        // Generate QR code
        if ($this->library === 'phpqrcode' && class_exists('QRcode')) {
            \QRcode::png($qr_data, $filepath, QR_ECLEVEL_L, 10);
        } elseif ($this->library === 'endroid' && class_exists('Endroid\QrCode\QrCode')) {
            $qrCode = new \Endroid\QrCode\QrCode($qr_data);
            $qrCode->setSize(300);
            $qrCode->setMargin(10);
            $qrCode->writeFile($filepath);
        } else {
            // Fallback to simple SVG
            $this->generateFallbackQR($qr_data, $filepath);
        }
        
        // Save to database
        $this->saveQRCode($event_id, $qr_data, $filename);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'url' => '/uploads/qr_codes/' . $filename,
            'data' => $qr_data
        ];
    }
    
    /**
     * Generate fallback QR (simple SVG)
     */
    private function generateFallbackQR($data, $filepath) {
        $svg = '<?xml version="1.0" encoding="UTF-8"?>
        <svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 300 300">
            <rect width="300" height="300" fill="#ffffff"/>
            <text x="150" y="150" text-anchor="middle" dominant-baseline="middle" font-family="Arial" font-size="14" fill="#000000">
                QR: ' . substr($data, 0, 30) . '...
            </text>
            <rect x="50" y="50" width="200" height="200" fill="none" stroke="#000000" stroke-width="2"/>
        </svg>';
        
        file_put_contents($filepath, $svg);
    }
    
    /**
     * Save QR code info to database
     */
    private function saveQRCode($event_id, $qr_data, $filename) {
        $data = [
            'event_id' => $event_id,
            'qr_data' => $qr_data,
            'filename' => $filename,
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        // Check if exists
        $existing = db_fetch("SELECT id FROM event_qr_codes WHERE event_id = ?", [$event_id]);
        
        if ($existing) {
            db_update('event_qr_codes', $data, 'event_id = ?', [$event_id]);
        } else {
            db_insert('event_q