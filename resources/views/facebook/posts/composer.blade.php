<x-layout title="Compose Post">
<div class="card" style="max-width:700px">
    <div class="card-header"><h3>New Facebook Post</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('facebook.posts.store') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">Post Type</label>
                <select name="post_type" class="form-control" id="postType" onchange="toggleFields()">
                    <option value="text">Text Only</option>
                    <option value="photo">Photo(s)</option>
                    <option value="video">Video</option>
                    <option value="link">Link</option>
                    <option value="carousel">Carousel (Multiple Photos)</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Message</label>
                <textarea name="message" class="form-control" placeholder="What's on your mind?" rows="5">{{ old('message') }}</textarea>
            </div>
            <div class="form-group" id="mediaField" style="display:none">
                <label class="form-label">Media URLs (one per line)</label>
                <textarea name="media_urls_raw" class="form-control" rows="3" placeholder="https://example.com/image.jpg">{{ old('media_urls_raw') }}</textarea>
                <div class="text-xs text-muted" style="margin-top:4px">Enter full URLs to images/videos, one per line</div>
            </div>
            <div class="form-group" id="linkField" style="display:none">
                <label class="form-label">Link URL</label>
                <input type="url" name="link_url" class="form-control" placeholder="https://example.com" value="{{ old('link_url') }}">
            </div>
            <div class="form-group">
                <label class="form-label">Schedule (optional)</label>
                <input type="datetime-local" name="scheduled_at" class="form-control" value="{{ old('scheduled_at') }}">
                <div class="text-xs text-muted" style="margin-top:4px">Leave empty to publish immediately</div>
            </div>
            <button type="submit" class="btn btn-primary">🚀 Publish Post</button>
        </form>
    </div>
</div>
<script>
function toggleFields(){
    const t=document.getElementById('postType').value;
    document.getElementById('mediaField').style.display=['photo','video','carousel'].includes(t)?'block':'none';
    document.getElementById('linkField').style.display=t==='link'?'block':'none';
}
document.querySelector('form').addEventListener('submit',function(e){
    const raw=document.querySelector('[name="media_urls_raw"]');
    if(raw&&raw.value){
        const urls=raw.value.split('\n').filter(u=>u.trim());
        urls.forEach(u=>{const i=document.createElement('input');i.type='hidden';i.name='media_urls[]';i.value=u.trim();this.appendChild(i);});
    }
});
</script>
</x-layout>
