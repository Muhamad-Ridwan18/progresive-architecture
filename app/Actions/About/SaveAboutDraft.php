<?php

namespace App\Actions\About;

use App\Actions\Projects\StaleDraftException;
use App\Models\AboutPage;
use App\Support\AboutContent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Simpan hasil editan About Us sebagai draft (auto-save, SRS 11.1). Versi published tidak disentuh.
 * Nomor versi draft mencegah dua tab/administrator saling menimpa (SRS FR-WF-004).
 */
class SaveAboutDraft
{
    /**
     * @param  array<string, mixed>  $content
     *
     * @throws StaleDraftException
     * @throws ValidationException
     */
    public function handle(AboutPage $page, array $content, int $expectedVersion, ?int $userId = null, ?string $editorId = null): AboutPage
    {
        // Id diambil dari state formulir MENTAH (termasuk item yang belum diberi nama/judul), supaya foto yang
        // baru diunggah tidak terhapus sebelum teksnya diketik.
        $memberIds = $this->itemIds($content['team'] ?? []);
        $valueIds = $this->itemIds($content['values'] ?? []);

        $content = AboutContent::validated($content);

        return DB::transaction(function () use ($page, $content, $memberIds, $valueIds, $expectedVersion, $userId, $editorId): AboutPage {
            $locked = AboutPage::query()->lockForUpdate()->findOrFail($page->getKey());

            // Versi usang ditolak, KECUALI penyimpanan terakhir dilakukan editor yang sama: permintaan
            // simpan dari satu tab bisa tumpang tindih dan yang kedua membawa versi lama. Isinya tetap
            // lebih baru (kumulatif), jadi aman diterima. Tab lain / admin lain tetap ditolak.
            $sameEditor = $editorId !== null && $locked->draft_editor === $editorId;

            if ($locked->draft_version !== $expectedVersion && ! $sameEditor) {
                throw new StaleDraftException;
            }

            $locked->forceFill([
                'draft' => $content,
                'draft_version' => $locked->draft_version + 1,
                'draft_editor' => $editorId,
                'updated_by' => $userId,
            ])->save();

            $locked->pruneTeamPhotos($memberIds);
            $locked->pruneValuePhotos($valueIds);
            $locked->syncStatus();

            return $locked->refresh();
        });
    }

    /**
     * @param  mixed  $items  daftar item formulir (anggota tim atau nilai perusahaan)
     * @return list<string>
     */
    private function itemIds(mixed $items): array
    {
        return collect($items)
            ->filter(fn ($item) => is_array($item) && filled($item['id'] ?? null))
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }
}
