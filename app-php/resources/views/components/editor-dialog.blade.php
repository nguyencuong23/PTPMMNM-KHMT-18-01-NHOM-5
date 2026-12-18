@once('toast-script')
    <script src="{{ asset('toast.js') }}?v={{ filemtime(public_path('toast.js')) }}" defer></script>
@endonce
<script src="{{ asset('editor-dialog.js') }}?v={{ filemtime(public_path('editor-dialog.js')) }}" defer></script>
<dialog id="editor" aria-labelledby="editor-title">
    <template><x-toast message="Vui lòng kiểm tra các trường được báo lỗi." error /></template>
    <div class="editor-body">
        <header>
            <h2 id="editor-title"></h2>
            <button type="button" data-dismiss aria-label="Đóng">
                <svg width="20" height="20" viewBox="0 0 20 20" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M4 4l12 12M16 4 4 16"/>
                </svg>
            </button>
        </header>
        <div data-fields></div>
        <footer>
            <button class="button button-outline" type="button" data-dismiss>Hủy</button>
            <button class="button" type="submit" form="editor-form"></button>
        </footer>
    </div>
</dialog>
