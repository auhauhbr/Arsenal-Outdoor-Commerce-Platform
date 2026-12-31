<?php

use App\Enums\AdminRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

function galleryFile(string $name = 'photo.webp', ?string $bytes = null): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $bytes ?? file_get_contents(public_path('images/gear/boot.webp')));
}

beforeEach(function () {
    $this->disk = Storage::fake('local');
    $this->actingAs(User::factory()->create(['admin_role' => AdminRole::Admin, 'active' => true]), 'admin');
    $this->item = Product::factory()->published()->create();
    $this->url = '/en/admin/products/'.$this->item->id;
    $this->data = $this->item->only(['name', 'brand_id', 'category_id', 'sku']);
    $this->cover = $this->item->images->first();
});

it('converts multiple uploads, preserves dimensions and serves the new public cover', function () {
    $png = (new Process(['magick', '-size', '2000x500', 'xc:none', 'png:-']))->mustRun()->getOutput();
    $jpeg = (new Process(['magick', '-size', '20x40', 'xc:blue', 'jpeg:-']))->mustRun()->getOutput();
    $this->post($this->url, $this->data + ['_method' => 'PUT', 'gallery' => [
        1 => ['id' => $this->cover->id],
        0 => ['file' => galleryFile('large.png', $png), 'alt' => ['en' => 'Cover', 'pt-BR' => 'Capa']],
        2 => ['file' => galleryFile('small.jpg', $jpeg)],
    ]])->assertSessionHasNoErrors();
    $images = $this->item->refresh()->images;
    expect($images->pluck('position')->all())->toBe([0, 1, 2])->and($images[1]->id)->toBe($this->cover->id);
    foreach ([0 => [1600, 400], 2 => [20, 40]] as $i => $dimensions) {
        $path = $images[$i]->path;
        expect($path)->toMatch('~^/images/products/[a-f0-9]{32}\.webp$~');
        $content = $this->disk->get(substr($path, 8));
        expect(array_slice(getimagesizefromstring($content), 0, 3))->toBe([...$dimensions, IMAGETYPE_WEBP]);
        if ($i === 0) {
            $alpha = new Process(['magick', 'webp:-', '-format', '%[opaque]', 'info:']);
            expect(strtolower($alpha->setInput($content)->mustRun()->getOutput()))->toBe('false');
        }
        expect($this->get($path)->assertOk()->assertHeader('Content-Type', 'image/webp')->streamedContent())->toBe($content);
    }
    $this->get('/pt-br/products/'.$this->item->slug)->assertOk()->assertInertia(fn ($page) => $page
        ->where('product.image', $images[0]->path)->where('product.gallery.0.alt', 'Capa'));
});

it('reorders images, updates translations and preserves shared files and demonstration images', function () {
    $path = '/images/products/'.str_repeat('a', 32).'.webp';
    $key = substr($path, 8);
    $this->disk->put($key, 'shared');
    $other = Product::factory()->create();
    $shared = $other->images()->create(['path' => $path, 'position' => 0, 'alt' => []]);
    $second = $this->item->images()->create(['path' => $path, 'position' => 1, 'alt' => []]);
    $this->put($this->url, $this->data + ['gallery' => [
        ['id' => $second->id, 'alt' => ['es' => 'Vista']], ['id' => $this->cover->id],
    ]])->assertSessionHasNoErrors();
    expect($this->item->refresh()->images->first()->id)->toBe($second->id)->and($second->fresh()->alt)->toBe(['es' => 'Vista']);
    $this->put($this->url, $this->data + ['removed' => [$second->id], 'gallery' => [['id' => $this->cover->id]]])->assertSessionHasNoErrors();
    $this->disk->assertExists($key);
    $this->put('/en/admin/products/'.$other->id, $other->only(['sku', 'brand_id', 'category_id'])
        + ['removed' => [$shared->id], 'gallery' => []])->assertSessionHasNoErrors();
    $this->disk->assertMissing($key);
    $this->put($this->url, $this->data + ['removed' => [$this->cover->id],
        'gallery' => [['local' => '/images/gear/cap.webp']]])->assertSessionHasNoErrors();
    expect(is_file(public_path($this->cover->path)))->toBeTrue();
});

it('rejects spoofed, corrupt, oversized and excessive files without writing anything', function () {
    $bytes = file_get_contents(public_path('images/gear/boot.webp'));
    $huge = (new Process(['magick', '-size', '8200x1', 'xc:red', 'png:-']))->mustRun()->getOutput();
    $this->post($this->url, $this->data + ['_method' => 'PUT', 'gallery' => [
        ['file' => galleryFile('large.webp')->size(5121)],
    ]])->assertSessionHasErrors(['gallery.0.file']);
    $this->post($this->url, $this->data + ['_method' => 'PUT', 'gallery' => [
        ['file' => galleryFile('evil.png', '<svg/>')], ['file' => galleryFile('file.php')],
        ['file' => galleryFile('broken.webp', substr($bytes, 0, 80))],
        ['file' => galleryFile('huge.png', $huge)], ['file' => galleryFile('wrong.jpg')],
    ]])->assertSessionHasErrors(array_map(fn ($i) => "gallery.$i.file", range(0, 4)));
    $this->put($this->url, $this->data + ['gallery' => array_fill(0, 9, ['id' => $this->cover->id])])->assertSessionHasErrors('gallery');
    expect($this->disk->allFiles())->toBeEmpty();
});

it('blocks foreign references, arbitrary paths and removing the last published image', function () {
    $foreign = Product::factory()->published()->create()->images->first();
    $this->put($this->url, $this->data + ['gallery' => [['id' => $foreign->id]]])->assertSessionHasErrors('gallery');
    $this->put($this->url, $this->data + ['gallery' => [['local' => '/images/gear/../bad.webp']]])->assertSessionHasErrors('gallery.0.local');
    $this->put($this->url, $this->data + ['removed' => [$this->cover->id]])->assertSessionHasErrors('gallery');
    expect($this->cover->fresh())->not->toBeNull();
});

it('cleans up new files and restores the old gallery when publication validation fails', function () {
    $this->item->brand()->update(['active' => false]);
    $this->post($this->url, $this->data + ['_method' => 'PUT', 'gallery' => [['file' => galleryFile()]],
        'removed' => [$this->cover->id]])->assertSessionHasErrors('product');
    expect($this->disk->allFiles())->toBeEmpty()->and($this->cover->fresh())->not->toBeNull();
});

it('allows editor uploads to drafts only and rolls back a failed storage write', function () {
    $this->actingAs(User::factory()->create(['admin_role' => AdminRole::Editor, 'active' => true]), 'admin');
    $this->post($this->url, $this->data + ['_method' => 'PUT', 'gallery' => [['file' => galleryFile()]]])->assertForbidden();
    $draft = Product::factory()->create();
    $url = '/en/admin/products/'.$draft->id;
    $data = $draft->only(['sku', 'brand_id', 'category_id']) + ['_method' => 'PUT'];
    $this->post($url, $data + ['gallery' => [['file' => galleryFile()]]])->assertSessionHasNoErrors();
    $image = $draft->images->first();
    $disk = Mockery::mock($this->disk);
    $disk->shouldReceive('put')->once()->andReturnFalse();
    Storage::shouldReceive('disk')->with('local')->andReturn($disk);
    $this->post($url, $data + ['gallery' => [['file' => galleryFile()]], 'removed' => [$image->id]])
        ->assertSessionHasErrors('gallery.0.file');
    expect($image->fresh())->not->toBeNull();
    $this->disk->assertExists(substr($image->path, 8));
});
