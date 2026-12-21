<div class="row g-3 application-form-grid">
    <div class="col-md-6">
        <label class="form-label" for="full_name">Full legal name</label>
        <input id="full_name" name="full_name" class="form-control" value="{{ old('full_name', $member->full_name ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="mobile">Mobile</label>
        <input id="mobile" name="mobile" class="form-control" value="{{ old('mobile', $member->mobile ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="father_name">Father's name</label>
        <input id="father_name" name="father_name" class="form-control" value="{{ old('father_name', $member->father_name ?? '') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="mother_name">Mother's name</label>
        <input id="mother_name" name="mother_name" class="form-control" value="{{ old('mother_name', $member->mother_name ?? '') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="date_of_birth">Date of birth</label>
        <input id="date_of_birth" type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', isset($member) && $member->date_of_birth ? $member->date_of_birth->format('Y-m-d') : '') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="email">Email</label>
        <input id="email" type="email" name="email" class="form-control" value="{{ old('email', $member->email ?? '') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="profession">Profession</label>
        <input id="profession" name="profession" class="form-control" value="{{ old('profession', $member->profession ?? '') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="committed_share_quantity">Share quantity</label>
        <input id="committed_share_quantity" type="number" name="committed_share_quantity" class="form-control" min="0.0001" step="0.0001" value="{{ old('committed_share_quantity', $member->committed_share_quantity ?? '') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="nid_document">NID</label>
        <input id="nid_document" type="file" name="nid_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf" @if(!isset($member)) required @endif>
        <small class="form-text text-warning-emphasis fw-semibold">Warning: Maximum file size is 5 MB. JPG, PNG, or PDF.</small>
        @if(isset($member) && $member->nid_document_path)<small class="form-text text-muted">Current NID is saved; upload a new file to replace it.</small>@endif
    </div>
    <div class="col-md-4">
        <label class="form-label" for="profile_image">Profile image</label>
        <input id="profile_image" type="file" name="profile_image" class="form-control" accept="image/jpeg,image/png,image/webp" @if(!isset($member)) required @endif>
        <small class="form-text text-warning-emphasis fw-semibold">Warning: Maximum file size is 5 MB. JPG, PNG, or WebP.</small>
        @if(isset($member) && $member->profile_image_path)<small class="form-text text-muted">Current image is saved; upload a new file to replace it.</small>@endif
    </div>
    <div class="col-md-4">
        <label class="form-label" for="signature_image">Signature image</label>
        <input id="signature_image" type="file" name="signature_image" class="form-control" accept="image/jpeg,image/png,image/webp" @if(!isset($member)) required @endif>
        <small class="form-text text-warning-emphasis fw-semibold">Warning: Maximum file size is 5 MB. JPG, PNG, or WebP.</small>
        @if(isset($member) && $member->signature_image_path)<small class="form-text text-muted">Current signature is saved; upload a new file to replace it.</small>@endif
    </div>
</div>

<section class="nominee-section mt-4" aria-labelledby="nomineeSectionTitle">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h6 id="nomineeSectionTitle" class="mb-1">Nominee KYC</h6>
            <small class="text-muted">Add at least one nominee. Percentages across all nominees must total 100%.</small>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm" data-nominee-add>
            <span class="material-symbols-rounded" aria-hidden="true">person_add</span>Add nominee
        </button>
    </div>
    @error('nominees')
        <div class="alert alert-danger py-2" role="alert">{{ $message }}</div>
    @enderror

    @php
        $defaultNominees = isset($member)
            ? $member->nominees->map(fn ($nominee) => [
                'id' => $nominee->id,
                'name' => $nominee->name,
                'relationship' => $nominee->relationship,
                'mobile' => $nominee->mobile,
                'nid_number' => $nominee->nid_number,
                'percentage' => $nominee->percentage,
                'photo_path' => $nominee->photo_path,
                'nid_document_path' => $nominee->nid_document_path,
            ])->all()
            : [];
        $oldNominees = array_values(array_filter((array) old('nominees', $defaultNominees), 'is_array'));
        if ($oldNominees === []) {
            $oldNominees = [[]];
        }
    @endphp
    <div class="nominee-list" data-nominee-list>
        @foreach($oldNominees as $index => $nominee)
            <div class="nominee-card border rounded p-3" data-nominee-row>
                @if(!empty($nominee['id']))<input type="hidden" name="nominees[{{ $index }}][id]" value="{{ $nominee['id'] }}">@endif
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <strong>Nominee <span data-nominee-number>{{ $index + 1 }}</span></strong>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-nominee-remove @if($loop->first) disabled @endif>Remove</button>
                </div>
                <div class="nominee-fields mt-3">
                    <div>
                        <label class="form-label" for="nominee_{{ $index }}_name">Full name</label>
                        <input id="nominee_{{ $index }}_name" name="nominees[{{ $index }}][name]" class="form-control" value="{{ $nominee['name'] ?? '' }}" required>
                        @error("nominees.$index.name")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="nominee_{{ $index }}_relationship">Relationship</label>
                        <input id="nominee_{{ $index }}_relationship" name="nominees[{{ $index }}][relationship]" class="form-control" value="{{ $nominee['relationship'] ?? '' }}" required>
                        @error("nominees.$index.relationship")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="nominee_{{ $index }}_mobile">Mobile</label>
                        <input id="nominee_{{ $index }}_mobile" name="nominees[{{ $index }}][mobile]" class="form-control" value="{{ $nominee['mobile'] ?? '' }}" required>
                        @error("nominees.$index.mobile")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="nominee_{{ $index }}_nid_number">NID number</label>
                        <input id="nominee_{{ $index }}_nid_number" name="nominees[{{ $index }}][nid_number]" class="form-control" value="{{ $nominee['nid_number'] ?? '' }}" required>
                        @error("nominees.$index.nid_number")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="nominee_{{ $index }}_percentage">Share percentage</label>
                        <div class="input-group">
                            <input id="nominee_{{ $index }}_percentage" type="number" name="nominees[{{ $index }}][percentage]" class="form-control" min="0.01" max="100" step="0.01" value="{{ $nominee['percentage'] ?? '' }}" required>
                            <span class="input-group-text">%</span>
                        </div>
                        @error("nominees.$index.percentage")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="nominee_{{ $index }}_photo">Photo</label>
                        <input id="nominee_{{ $index }}_photo" type="file" name="nominees[{{ $index }}][photo]" class="form-control" accept="image/jpeg,image/png,image/webp" @if(!isset($member) || empty($nominee['id'])) required @endif>
                        <small class="form-text text-warning-emphasis fw-semibold">Warning: Maximum file size is 5 MB. JPG, PNG, or WebP.</small>
                        @if(isset($member) && !empty($nominee['id']))<small class="form-text text-muted">Current photo is saved; upload a new file to replace it.</small>@endif
                        @error("nominees.$index.photo")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="nominee_{{ $index }}_nid_document">NID copy</label>
                        <input id="nominee_{{ $index }}_nid_document" type="file" name="nominees[{{ $index }}][nid_document]" class="form-control" accept=".jpg,.jpeg,.png,.pdf" @if(!isset($member) || empty($nominee['id'])) required @endif>
                        <small class="form-text text-warning-emphasis fw-semibold">Warning: Maximum file size is 5 MB. JPG, PNG, or PDF.</small>
                        @if(isset($member) && !empty($nominee['id']))<small class="form-text text-muted">Current NID is saved; upload a new file to replace it.</small>@endif
                        @error("nominees.$index.nid_document")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <template data-nominee-template>
        <div class="nominee-card border rounded p-3" data-nominee-row>
            <div class="d-flex justify-content-between align-items-center gap-2">
                <strong>Nominee <span data-nominee-number></span></strong>
                <button type="button" class="btn btn-outline-danger btn-sm" data-nominee-remove>Remove</button>
            </div>
            <div class="nominee-fields mt-3">
                <div>
                    <label class="form-label" for="nominee___INDEX___name">Full name</label>
                    <input id="nominee___INDEX___name" name="nominees[__INDEX__][name]" class="form-control" required>
                </div>
                <div>
                    <label class="form-label" for="nominee___INDEX___relationship">Relationship</label>
                    <input id="nominee___INDEX___relationship" name="nominees[__INDEX__][relationship]" class="form-control" required>
                </div>
                <div>
                    <label class="form-label" for="nominee___INDEX___mobile">Mobile</label>
                    <input id="nominee___INDEX___mobile" name="nominees[__INDEX__][mobile]" class="form-control" required>
                </div>
                <div>
                    <label class="form-label" for="nominee___INDEX___nid_number">NID number</label>
                    <input id="nominee___INDEX___nid_number" name="nominees[__INDEX__][nid_number]" class="form-control" required>
                </div>
                <div>
                    <label class="form-label" for="nominee___INDEX___percentage">Share percentage</label>
                    <div class="input-group">
                        <input id="nominee___INDEX___percentage" type="number" name="nominees[__INDEX__][percentage]" class="form-control" min="0.01" max="100" step="0.01" required>
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="nominee___INDEX___photo">Photo</label>
                    <input id="nominee___INDEX___photo" type="file" name="nominees[__INDEX__][photo]" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                    <small class="form-text text-warning-emphasis fw-semibold">Warning: Maximum file size is 5 MB. JPG, PNG, or WebP.</small>
                </div>
                <div>
                    <label class="form-label" for="nominee___INDEX___nid_document">NID copy</label>
                    <input id="nominee___INDEX___nid_document" type="file" name="nominees[__INDEX__][nid_document]" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    <small class="form-text text-warning-emphasis fw-semibold">Warning: Maximum file size is 5 MB. JPG, PNG, or PDF.</small>
                </div>
            </div>
        </div>
    </template>
</section>
