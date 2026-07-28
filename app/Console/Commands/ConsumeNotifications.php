<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;

class ConsumeNotifications extends Command
{
    protected $signature = 'notifications:consume';
    protected $description = 'Consume notifications from Python backend via Redis';

    public function handle()
    {
        $this->info('🔄 Starting notification consumer...');
        
        while (true) {
            try {
                // Blocking pop from Redis queue (5 second timeout)
                $notification = Redis::connection()->brpop(['laravel:notifications:queue'], 5);
                
                if ($notification) {
                    $data = json_decode($notification[1], true);
                    
                    if ($data) {
                        $this->processNotification($data);
                    }
                }
                
            } catch (\Exception $e) {
                $this->error("❌ Error: " . $e->getMessage());
                sleep(1);
            }
        }
    }
    
    protected function processNotification(array $data)
    {
        try {
            // Insert into notifications table
            $notificationId = DB::table('notifications')->insertGetId([
                'id' => \Illuminate\Support\Str::uuid(),
                'type' => 'App\\Notifications\\SystemNotification',
                'notifiable_type' => 'App\\Models\\User',
                'notifiable_id' => $data['user_id'],
                'data' => json_encode([
                    'title' => $data['title'],
                    'message' => $data['message'],
                    'type' => $data['type'],
                    'data' => $data['data'] ?? null,
                ]),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            $this->info("✅ Saved: {$data['title']} (User {$data['user_id']})");
            
        } catch (\Exception $e) {
            $this->error("❌ Failed: " . $e->getMessage());
        }
    }
}
