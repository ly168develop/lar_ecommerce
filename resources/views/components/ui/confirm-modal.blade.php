{{-- One shared confirmation dialog. Trigger with:
     <button type="button" data-confirm data-action="URL" data-method="DELETE" data-message="..." data-confirm-label="Xoá"> --}}
<x-ui.modal id="confirmModal" title="Xác nhận">
    <p id="confirmModalMessage" class="mb-0"></p>
    <x-slot:footer>
        <form method="POST" id="confirmModalForm" data-no-loading>
            @csrf
            <input type="hidden" name="_method" value="POST" id="confirmModalMethod">
            <input type="hidden" name="status" value="" id="confirmModalStatus" disabled>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Huỷ</button>
            <button type="submit" class="btn btn-danger" id="confirmModalSubmit">Xác nhận</button>
        </form>
    </x-slot:footer>
</x-ui.modal>
