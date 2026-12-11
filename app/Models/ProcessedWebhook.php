<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Webhook ids already handled, so retries and duplicate deliveries are processed once. */
class ProcessedWebhook extends Model
{
    protected $fillable = ['webhook_id', 'topic', 'shop'];
}
