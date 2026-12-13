<div id="modalLogout" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4"
    role="dialog" aria-modal="true" aria-labelledby="logoutTitle" aria-describedby="logoutDescription">
    <div class="w-full max-w-lg rounded-xl bg-[#e2e1ce] px-8 py-10 text-center shadow-xl sm:px-10">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-[#841719]/20 text-[#841719]">
            <svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 012 2v14a2 2 0 01-2 2h-6" />
            </svg>
        </div>
        <h2 id="logoutTitle" class="mt-7 text-xl font-bold text-black">Keluar dari SIMTA?</h2>
        <p id="logoutDescription" class="mx-auto mt-4 max-w-xs text-xs leading-relaxed text-gray-800">
            Anda akan keluar dari akun. Pastikan data yang Anda isi sudah tersimpan.
        </p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <button type="button" id="btnBatalLogout"
                class="w-full rounded-md border border-gray-300 bg-white px-5 py-2 text-sm font-semibold text-black hover:bg-gray-50">
                Batal
            </button>
            <form action="{{ route('logout') }}" method="POST" class="w-full">
                @csrf
                <button type="submit"
                    class="w-full rounded-md bg-[#841719] px-5 py-2 text-sm font-semibold text-white hover:bg-[#6f1214]">
                    Ya, Logout
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('modalLogout');
        const openButton = document.getElementById('btnLogout');
        const cancelButton = document.getElementById('btnBatalLogout');

        if (!modal || !openButton || !cancelButton) {
            return;
        }

        let previouslyFocusedElement = null;

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            if (previouslyFocusedElement) {
                previouslyFocusedElement.focus();
            }
        }

        openButton.addEventListener('click', function() {
            previouslyFocusedElement = document.activeElement;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            cancelButton.focus();
        });

        cancelButton.addEventListener('click', closeModal);
        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeModal();
            }
        });
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    });
</script>
