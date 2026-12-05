<!-- ============================================================
     SECTION 3: SCRIPTS
     ============================================================ -->
<script nonce="<?= csp_nonce() ?>">
let videoRowCounter = 0;

function addExerciseVideoRow() {
    const container = document.getElementById('exerciseVideosContainer');
    const idx = videoRowCounter++;
    const row = document.createElement('div');
    row.className = 'exercise-video-row';
    row.style.cssText = 'display: grid; grid-template-columns: 160px 1fr 1fr auto; gap: 8px; align-items: center; background: var(--clr-white); padding: 10px; border-radius: 6px; border: 1px solid var(--clr-border);';

    row.innerHTML = `
        <select name="video_types[${idx}]" class="form-control video-type-select" style="padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
            <option value="embed"><?= __('رابط يوتيوب', 'YouTube URL') ?></option>
            <option value="mp4"><?= __('رفع ملف MP4', 'Upload MP4/WEBM') ?></option>
        </select>
        <div class="row-url-wrap">
            <input type="url" name="video_urls[${idx}]" placeholder="https://www.youtube.com/watch?v=..." class="form-control" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
        </div>
        <div class="row-file-wrap" style="display: none;">
            <input type="file" name="video_files[${idx}]" accept="video/mp4,video/webm" class="form-control" style="width: 100%; padding: 6px; border-radius: 4px; border: 1px solid var(--clr-border);">
        </div>
        <input type="text" name="video_titles[${idx}]" placeholder="<?= __('عنوان اختياري (مثال: زاوية جانبية)', 'Optional title (e.g. Side Angle)') ?>" class="form-control" style="padding: 8px; border-radius: 4px; border: 1px solid var(--clr-border);">
        <button type="button" class="btn btn-outline-danger btn-sm remove-video-row-btn" style="padding: 6px 10px;" title="<?= __('إزالة', 'Remove') ?>">&times;</button>
    `;
    row.querySelector('.video-type-select').addEventListener('change', function () {
        toggleRowVideoInput(this);
    });
    row.querySelector('.remove-video-row-btn').addEventListener('click', function () {
        removeExerciseVideoRow(this);
    });
    container.appendChild(row);
}

function toggleRowVideoInput(selectEl) {
    const row = selectEl.closest('.exercise-video-row');
    if (!row) return;
    const urlWrap = row.querySelector('.row-url-wrap');
    const fileWrap = row.querySelector('.row-file-wrap');
    if (selectEl.value === 'mp4') {
        urlWrap.style.display = 'none';
        fileWrap.style.display = 'block';
    } else {
        urlWrap.style.display = 'block';
        fileWrap.style.display = 'none';
    }
}

function removeExerciseVideoRow(btnEl) {
    const row = btnEl.closest('.exercise-video-row');
    if (row) row.remove();
}

function renderExistingVideos(videos) {
    const box = document.getElementById('existingVideosList');
    box.innerHTML = '';
    if (!videos || videos.length === 0) {
        box.style.display = 'none';
        return;
    }
    box.style.display = 'block';
    const heading = document.createElement('div');
    heading.style.cssText = 'font-size: 0.85rem; font-weight: 600; color: var(--clr-secondary); margin-bottom: 6px;';
    heading.textContent = '<?= __('الفيديوهات الحالية (حدد للحذف):', 'Current Videos (check to delete):') ?>';
    box.appendChild(heading);

    videos.forEach(v => {
        if (!v.id) return;
        const item = document.createElement('label');
        item.style.cssText = 'display: flex; align-items: center; gap: 8px; padding: 6px 10px; background: var(--clr-white); border: 1px solid var(--clr-border); border-radius: 6px; margin-bottom: 6px; font-size: 0.85rem; cursor: pointer;';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.name = 'delete_video_ids[]';
        cb.value = v.id;
        const badge = document.createElement('span');
        badge.className = 'badge';
        badge.style.cssText = 'background: var(--clr-primary); color: #fff; font-size: 0.72rem; padding: 2px 6px; border-radius: 4px;';
        badge.textContent = (v.video_type === 'mp4') ? 'MP4' : 'YouTube';
        const txt = document.createElement('span');
        txt.style.cssText = 'overflow: hidden; text-overflow: ellipsis; white-space: nowrap;';
        txt.textContent = (v.title_en || v.title_ar ? (v.title_en || v.title_ar) + ' — ' : '') + v.video_url;
        item.appendChild(cb);
        item.appendChild(badge);
        item.appendChild(txt);
        box.appendChild(item);
    });
}

function openForm(editData = null) {
    const card = document.getElementById('exerciseFormCard');
    const form = document.getElementById('exerciseForm');
    const formTitle = document.getElementById('formTitle');
    const formAction = document.getElementById('formAction');
    const formExerciseId = document.getElementById('formExerciseId');
    const container = document.getElementById('exerciseVideosContainer');
    
    // Reset
    form.reset();
    container.innerHTML = '';
    videoRowCounter = 0;
    
    if (editData) {
        formTitle.innerText = '<?= __('تعديل تمرين', 'Edit Exercise') ?>';
        formAction.value = 'edit_exercise';
        formExerciseId.value = editData.id;
        
        form.elements['title_ar'].value = editData.title_ar;
        form.elements['title_en'].value = editData.title_en;
        form.elements['category_id'].value = editData.category_id;
        form.elements['muscle_target_ar'].value = editData.muscle_target_ar;
        form.elements['muscle_target_en'].value = editData.muscle_target_en;
        form.elements['difficulty_level'].value = editData.difficulty_level;
        form.elements['instructions_ar'].value = editData.instructions_ar;
        form.elements['instructions_en'].value = editData.instructions_en;
        form.elements['default_sets'].value = editData.default_sets;
        form.elements['default_reps'].value = editData.default_reps;
        form.elements['precautions_ar'].value = editData.precautions_ar;
        form.elements['precautions_en'].value = editData.precautions_en;

        renderExistingVideos(editData.videos || []);
        addExerciseVideoRow();
    } else {
        formTitle.innerText = '<?= __('إضافة تمرين جديد', 'Add New Exercise') ?>';
        formAction.value = 'add_exercise';
        formExerciseId.value = '';
        renderExistingVideos([]);
        addExerciseVideoRow();
    }
    
    card.style.display = 'block';
    if (typeof gsap !== 'undefined') {
        gsap.fromTo(card, { opacity: 0, y: -20 }, { opacity: 1, y: 0, duration: 0.5 });
    }
}

function closeForm() {
    document.getElementById('exerciseFormCard').style.display = 'none';
}

// GSAP Entrance Animations for page load
document.addEventListener("DOMContentLoaded", () => {
    if (typeof gsap !== 'undefined') {
        gsap.from(".gs-reveal", { y: 30, opacity: 0, duration: 0.6, stagger: 0.1, ease: "power2.out" });
    }
});
</script>
