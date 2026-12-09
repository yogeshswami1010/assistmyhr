<?php

namespace App\Services;

use App\AtsEmailAttachment;
use Illuminate\Support\Facades\Schema;

class AtsEmailAttachments
{
    public const MAX_FILES = 3;
    public const MAX_BYTES = 2 * 1024 * 1024;

    public static function rules(): array
    {
        return ['attachments' => 'sometimes|array|max:3', 'attachments.*' => 'required|file|max:2048'];
    }

    public static function uploads(array $files): array
    {
        abort_if($files && !Schema::hasTable('ats_email_attachments'), 503, 'Email attachments require a workspace database update.');
        return array_map(fn ($file) => [
            'name' => $file->getClientOriginalName(), 'content' => $file->get(),
        ], $files);
    }

    public static function key(string $source): string
    {
        return $source === 'client' ? 'client_review_message_id' : 'candidate_email_message_id';
    }

    public static function save(string $source, int $messageId, array $files): void
    {
        foreach (array_slice($files, 0, self::MAX_FILES) as $file) {
            $content = $file['content'];
            if (!is_string($content) || strlen($content) > self::MAX_BYTES) continue;

            $name = self::filename($file['name']);
            AtsEmailAttachment::firstOrCreate([
                self::key($source) => $messageId,
                'fingerprint' => hash('sha256', $name."\0".$content),
            ], ['name' => $name, 'content' => base64_encode($content)]);
        }
    }

    public static function attach($mail, array $files): void
    {
        foreach ($files as $file) {
            $mail->attachData($file['content'], self::filename($file['name']), ['mime' => 'application/octet-stream']);
        }
    }

    public static function savedFiles(string $source, int $messageId): array
    {
        if (!Schema::hasTable('ats_email_attachments')) return [];

        return AtsEmailAttachment::where(self::key($source), $messageId)->get(['name', 'content'])
            ->map(fn ($file) => ['name' => $file->name, 'content' => base64_decode($file->content)])->all();
    }

    public static function links(string $source, array $messageIds): array
    {
        if (!$messageIds || !Schema::hasTable('ats_email_attachments')) return [];

        $key = self::key($source);
        return AtsEmailAttachment::whereIn($key, $messageIds)->orderBy('id')->get(['id', $key, 'name'])
            ->groupBy($key)->map(fn ($files) => $files->map(fn ($file) => [
                'name' => $file->name, 'url' => $file->download_url, 'preview_url' => $file->previewUrl(),
            ])->all())->all();
    }

    private static function filename(string $name): string
    {
        $name = mb_scrub(basename(str_replace('\\', '/', $name)), 'UTF-8');
        return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $name)), 0, 191) ?: 'attachment';
    }
}
