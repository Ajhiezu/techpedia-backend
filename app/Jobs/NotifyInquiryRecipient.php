<?php
namespace App\Jobs;
use App\Models\ContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
class NotifyInquiryRecipient implements ShouldQueue {
 use Queueable;
 public int $tries=3;
 public function __construct(public int $messageId) {}
 public function handle(): void {
  if (!config('inquiries.notifications_enabled')) return;
  $recipient=config('inquiries.recipient');
  if (!filter_var($recipient,FILTER_VALIDATE_EMAIL)) return;
  $message=ContactMessage::find($this->messageId);
  if (!$message) return;
  $body="A new inquiry has been saved.\nReference: ".$message->id."\nName: ".$message->name."\nEmail: ".$message->email."\nService: ".$message->service_needed."\n\n".$message->message;
  Mail::raw($body,fn($mail)=>$mail->to($recipient)->subject('New Techpedia project inquiry #'.$message->id));
 }
}
