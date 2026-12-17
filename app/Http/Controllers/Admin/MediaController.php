<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class MediaController extends Controller
{
    /** 编辑器与封面上传共用：收图 → 重编码 → 落盘 → 返回地址。 */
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

        return response()->json($result + ['ok' => true]);
    }
}
