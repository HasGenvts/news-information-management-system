<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class MediaController extends Controller
{
    /** 媒体库列表：网格展示已上传图片，可复制地址、删除。 */
    public function index(Request $request): View
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        $media = Media::query()
            ->when($keyword !== '', fn ($query) => $query->where('original_name', 'like', '%'.$keyword.'%'))
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return view('admin.media.index', [
            'media' => $media,
            'keyword' => $keyword,
            'totalSize' => (int) Media::sum('size'),
            'totalCount' => Media::count(),
        ]);
    }

    /** 编辑器与封面上传共用：收图 → 重编码 → 落盘 → 记库 → 返回地址。 */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif'],
        ], [
            'file.required' => '请选择要上传的图片。',
            'file.max' => '图片不能超过 5MB。',
            'file.mimes' => '只支持 JPG / PNG / WEBP / GIF 格式。',
            'file.file' => '上传中断，请重试。',
        ]);

        try {
            $result = ImageStore::store($request->file('file'));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Media::create([
            'path' => $result['path'],
            'thumb_path' => $result['thumb'],
            'original_name' => mb_substr((string) $request->file('file')->getClientOriginalName(), 0, 180),
            'mime' => (string) $request->file('file')->getMimeType(),
            'width' => $result['width'],
            'height' => $result['height'],
            'size' => $result['bytes'],
            'user_id' => $request->user()->id,
        ]);

        return response()->json($result + ['ok' => true]);
    }

    public function destroy(Media $media): RedirectResponse
    {
        ImageStore::delete($media->path);
        $media->delete();

        return back()->with('status', '图片已删除。');
    }
}
