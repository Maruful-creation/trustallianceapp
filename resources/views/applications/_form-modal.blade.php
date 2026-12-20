<div class="modal fade member-application-modal" id="memberApplicationModal" tabindex="-1" aria-labelledby="memberApplicationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="modal-content" data-blob-upload="{{ config('filesystems.member_documents_disk') === 'vercel_blob' ? 'true' : 'false' }}" data-blob-upload-user="{{ auth()->id() }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="memberApplicationModalLabel">New Member Application</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @include('applications._form-fields')
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">save</span>Submit</button>
            </div>
        </form>
    </div>
</div>
@if($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalElement = document.getElementById('memberApplicationModal');
            if (modalElement) {
                new bootstrap.Modal(modalElement).show();
            }
        });
    </script>
@endif
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const list = document.querySelector('[data-nominee-list]');
        const template = document.querySelector('[data-nominee-template]');
        const addButton = document.querySelector('[data-nominee-add]');
        if (!list || !template || !addButton) {
            return;
        }

        let nextIndex = list.querySelectorAll('[data-nominee-row]').length;
        const refreshRows = function () {
            const rows = Array.from(list.querySelectorAll('[data-nominee-row]'));
            rows.forEach(function (row, index) {
                row.querySelector('[data-nominee-number]').textContent = String(index + 1);
                row.querySelector('[data-nominee-remove]').disabled = rows.length === 1;
            });
        };

        addButton.addEventListener('click', function () {
            const row = template.content.firstElementChild.cloneNode(true);
            row.innerHTML = row.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
            list.append(row);
            refreshRows();
        });

        list.addEventListener('click', function (event) {
            const removeButton = event.target.closest('[data-nominee-remove]');
            if (!removeButton || list.querySelectorAll('[data-nominee-row]').length === 1) {
                return;
            }

            removeButton.closest('[data-nominee-row]').remove();
            refreshRows();
        });

        refreshRows();
    });
</script>
