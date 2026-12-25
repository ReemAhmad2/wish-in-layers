<x-admin title="آراء الزبائن">
<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('admin.reviews.store') }}">
  @csrf
  <h2>رأي جديد</h2>
  <label>اسم الزبون<input name="name" value="{{ old('name') }}" maxlength="100"></label>
  <label>الرأي<textarea name="text" rows="3" maxlength="1000" required>{{ old('text') }}</textarea></label>
  <x-photo label="صورة الزبون (إذا في)" hint="بلا صورة، بتبين الصورة الافتراضية." :fallback="\App\Models\Review::DEFAULT_IMAGE"/>
  <button class="btn">ضيف الرأي</button>
</form>
@forelse ($reviews as $review)
<div class="card form">
  <form class="form" id="r{{ $review->id }}" method="post" enctype="multipart/form-data" action="{{ route('admin.reviews.update', $review) }}">
    @csrf @method('put')
    <label>اسم الزبون<input name="name" value="{{ $review->name }}" maxlength="100"></label>
    <label>الرأي<textarea name="text" rows="3" maxlength="1000" required>{{ $review->text }}</textarea></label>
    <x-photo label="صورة الزبون" :value="$review->image" :fallback="\App\Models\Review::DEFAULT_IMAGE"/>
  </form>
  <div class="end-acts"><button class="btn ghost" form="r{{ $review->id }}">احفظ</button>
  <form class="danger" method="post" action="{{ route('admin.reviews.destroy', $review) }}" data-confirm="بدك تمحي هالرأي؟">@csrf @method('delete')<button>امحي</button></form></div>
</div>
@empty
<p class="empty">ما في آراء بعد. انسخ رأي حقيقي من غوغل أو الواتساب وضيفه هون.</p>
@endforelse
</x-admin>
