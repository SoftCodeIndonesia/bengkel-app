<div id="pic-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50" style="display:none;">
    <div class="bg-gray-800 rounded-lg shadow-xl border border-gray-700 w-full max-w-lg mx-4">
        <div class="flex justify-between items-center p-4 border-b border-gray-700">
            <div>
                <h3 class="text-lg font-semibold text-white">PIC Jasa</h3>
                <p id="pic-modal-subtitle" class="text-sm text-gray-400 mt-1"></p>
            </div>
            <button type="button" id="pic-modal-close" class="text-gray-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div id="pic-modal-body" class="p-4 max-h-[60vh] overflow-y-auto space-y-2">
        </div>
        <div class="flex justify-end gap-3 p-4 border-t border-gray-700">
            <button type="button" id="pic-modal-cancel"
                class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-md text-sm">Batal</button>
            <button type="button" id="pic-modal-save"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-sm">Simpan PIC</button>
        </div>
    </div>
</div>