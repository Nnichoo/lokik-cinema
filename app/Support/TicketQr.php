<?php
namespace App\Support;
use App\Models\Booking;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
/** The code opens the check-in page, so a staff phone camera works as well as the scanner on that page. */
class TicketQr {
    private static function address(Booking $b):string {return route('checkin.index',['kode'=>$b->kode_booking]);}
    /** The same code as rows of 0 and 1, for the Java app to draw. */
    public static function rows(Booking $b):array {
        $m=Encoder::encode(self::address($b),ErrorCorrectionLevel::L())->getMatrix();
        return array_map(fn($y)=>implode('',array_map(fn($x)=>$m->get($x,$y),range(0,$m->getWidth()-1))),range(0,$m->getHeight()-1));
    }
    public static function svg(Booking $b):string {
        $svg=(new Writer(new ImageRenderer(new RendererStyle(240,2),new SvgImageBackEnd())))->writeString(self::address($b));
        return preg_replace('/^<\?xml.*?\?>\s*/','',$svg);
    }
}
