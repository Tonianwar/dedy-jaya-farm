<?php

namespace App\Http\Controllers;

use App\Models\GoatTag;
use App\Support\GoatPublicUrl;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminGoatTagController extends Controller
{
    public function index(): View
    {
        $tags = GoatTag::query()->with('goat')->withCount('assignments')->orderBy('code')->paginate(20);

        return view('admin.goats.tags', compact('tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:goat_tags,code'],
        ]);
        $tag = GoatTag::query()->create([
            'code' => $data['code'],
            'token' => bin2hex(random_bytes(20)),
        ]);

        return back()->with('success', 'QR kambing '.$tag->code.' berhasil dibuat. URL tetap: '.GoatPublicUrl::forTag($tag));
    }

    public function svg(GoatTag $tag): Response
    {
        $result = (new SvgWriter)->write($this->makeQrCode($tag));

        return response($result->getString())
            ->header('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$tag->code.'.svg"');
    }

    public function png(GoatTag $tag): Response
    {
        $result = (new PngWriter)->write($this->makeQrCode($tag));

        return response($result->getString())
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'attachment; filename="'.$tag->code.'.png"');
    }

    private function makeQrCode(GoatTag $tag): QrCode
    {
        return QrCode::create(GoatPublicUrl::forTag($tag))
            ->setErrorCorrectionLevel(ErrorCorrectionLevel::High)
            ->setSize(1000)
            ->setMargin(24)
            ->setRoundBlockSizeMode(RoundBlockSizeMode::Margin);
    }
}
