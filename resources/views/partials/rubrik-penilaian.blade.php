<details class="mt-4 rounded-lg border border-gray-200 bg-gray-50">
    <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-gray-800">Lihat rubrik penilaian dan kriteria A/B/C</summary>
    <div class="overflow-x-auto border-t border-gray-200">
        <table class="w-full min-w-[900px] text-left text-xs">
            <thead class="bg-white text-gray-700">
                <tr>
                    <th class="p-3">Kriteria</th>
                    <th class="p-3">Bobot</th>
                    <th class="p-3">A (85–100)</th>
                    <th class="p-3">B (75–84)</th>
                    <th class="p-3">C (0–74)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-600">
                <tr>
                    <th class="p-3 font-semibold">Sistematika Penulisan</th>
                    <td class="p-3">{{ \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_sistematika'] }}%</td>
                    <td class="p-3">Skripsi tersusun sistematis sesuai pedoman akademik, bahasa sangat baik, dan tanpa kesalahan yang mengganggu.</td>
                    <td class="p-3">Struktur cukup sistematis; ada kesalahan kecil format atau bahasa yang tidak mengganggu pemahaman.</td>
                    <td class="p-3">Struktur kurang sistematis; banyak kesalahan format atau bahasa yang mengganggu pemahaman.</td>
                </tr>
                <tr>
                    <th class="p-3 font-semibold">Konten Skripsi</th>
                    <td class="p-3">{{ \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_konten'] }}%</td>
                    <td class="p-3">Analisis mendalam, teori relevan diterapkan dengan baik, dan kontribusi ilmiah signifikan.</td>
                    <td class="p-3">Analisis cukup baik dan teori relevan; penerapan kurang maksimal, tetapi kontribusi ilmiah tetap ada.</td>
                    <td class="p-3">Analisis kurang mendalam; teori kurang relevan atau tidak diterapkan dengan baik, dan kontribusi ilmiah rendah.</td>
                </tr>
                <tr>
                    <th class="p-3 font-semibold">Presentasi/Penguasaan Materi</th>
                    <td class="p-3">{{ \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_presentasi'] }}%</td>
                    <td class="p-3">Penyampaian sangat jelas, argumentasi kuat, mampu menjawab pertanyaan, dan menguasai materi.</td>
                    <td class="p-3">Penyampaian cukup jelas; beberapa argumen kurang kuat, jawaban masih terbatas, dan penguasaan cukup baik.</td>
                    <td class="p-3">Penyampaian kurang jelas, argumentasi lemah, kesulitan menjawab pertanyaan, dan penguasaan materi rendah.</td>
                </tr>
                <tr>
                    <th class="p-3 font-semibold">Penilaian Pembimbing</th>
                    <td class="p-3">{{ \App\Models\Jadwal::RUBRIC_WEIGHTS['nilai_pembimbing'] }}%</td>
                    <td class="p-3">Sangat aktif dan disiplin; revisi dilakukan dengan baik sesuai arahan pembimbing.</td>
                    <td class="p-3">Cukup aktif; ada perbaikan, tetapi revisi masih perlu ditingkatkan dan sebagian besar mengikuti masukan.</td>
                    <td class="p-3">Kurang aktif; revisi tidak maksimal atau tidak sesuai masukan pembimbing.</td>
                </tr>
            </tbody>
        </table>
    </div>
</details>
