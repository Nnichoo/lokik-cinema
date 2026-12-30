<?php
namespace App\Support;
use App\Models\Booking;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
/** The code opens the check-in page, so a staff phone camera works as well as the scanner on that page. */
class TicketQr {
    public static function svg(Booking $b):string {
        $svg=(new Writer(new ImageRenderer(new RendererStyle(240,2),new SvgImageBackEnd())))->writeString(route('checkin.index',['kode'=>$b->kode_booking]));
        return preg_replace('/^<\?xml.*?\?>\s*/','',$svg);
    }
}
