<?php
namespace App\Services\Printing;
use App\Models\PrinterDevice;
use RuntimeException;
class NetworkEscPosDriver implements PrinterDriverInterface {
 public function capabilities(): array {return ['direct_print'=>true,'requires_local_helper'=>false,'network_required'=>true,'cutter'=>true,'cash_drawer'=>false,'receipt'=>true,'status_verification'=>false,'note'=>'TCP socket delivery only; most ESC/POS printers do not confirm physical output.'];}
 public function validate(PrinterDevice $d): void {$c=$d->configuration??[]; if(empty($c['host'])||!filter_var($c['host'],FILTER_VALIDATE_IP) && !preg_match('/^[a-zA-Z0-9.-]+$/',$c['host'])) throw new RuntimeException('A valid printer IP address or hostname is required.'); $p=(int)($c['port']??9100); if($p<1||$p>65535) throw new RuntimeException('Printer port must be between 1 and 65535.');}
 public function test(PrinterDevice $d): array {$this->validate($d);$c=$d->configuration;$text="\x1B@\x1Ba\x01".setting('business_name','MensaSpa')."\nPRINTER DEVICE TEST\n".$d->name."\n".now()->toDateTimeString()."\n\n\x1Ba\x00";if(!empty($c['cut']))$text.="\x1DVA0";return $this->send($c['host'],(int)($c['port']??9100),$text);}
 public function print(PrinterDevice $d,string $content): array {$this->validate($d);return $this->send($d->configuration['host'],(int)($d->configuration['port']??9100),"\x1B@".$content);}
 private function send(string $host,int $port,string $payload): array {$e=0;$s='';$sock=@fsockopen($host,$port,$e,$s,3);if(!$sock)throw new RuntimeException("Network printer unreachable: $s ($e).");stream_set_timeout($sock,3);$n=fwrite($sock,$payload);fclose($sock);if($n===false||$n!==strlen($payload))throw new RuntimeException('Printer accepted a TCP connection but the complete print payload could not be sent.');return ['status'=>'dispatched','bytes'=>$n,'message'=>'Print data dispatched over TCP. Physical output is not confirmed by this printer protocol.'];}
}
