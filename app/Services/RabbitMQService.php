<?php

namespace App\Services;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Support\Facades\Log;

class RabbitMQService
{
    private AMQPStreamConnection $connection;
    private \PhpAmqpLib\Channel\AMQPChannel $channel;
    private string $exchange = 'sembako.exchange';

    public function __construct()
    {
        $this->connection = new AMQPStreamConnection(
            config('rabbitmq.host'),
            config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
        );

        $this->channel = $this->connection->channel();

        // Deklarasi exchange sekali saja
        $this->channel->exchange_declare(
            $this->exchange,
            'topic',      // tipe: topic routing
            false,        // passive
            true,         // durable (survive restart)
            false         // auto-delete
        );
    }

    /**
     * Publish pesan ke exchange dengan routing key tertentu.
     */
    public function publish(string $routingKey, array $payload): void
    {
        $body = json_encode([
            ...$payload,
            'timestamp' => now()->toISOString(),
        ]);

        $msg = new AMQPMessage($body, [
            'content_type'  => 'application/json',
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT, // survive restart
        ]);

        $this->channel->basic_publish($msg, $this->exchange, $routingKey);

        Log::info("[RabbitMQ] Published → {$routingKey}", $payload);
    }

    public function __destruct()
    {
        $this->channel->close();
        $this->connection->close();
    }
}
