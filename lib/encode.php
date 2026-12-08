<?php
namespace encode;

class Encode
{
    private $skey;

    public function __construct(string $skey = 'webframe')
    {
        $this->skey = $skey !== '' ? $skey : 'webframe';
    }

    public function encode(string $string = ''): string
    {
        $strArr = str_split(base64_encode($string));
        $strCount = count($strArr);
        foreach (str_split($this->skey) as $key => $value) {
            $key < $strCount && $strArr[$key] .= $value;
        }
        return str_replace(['=', '+', '/'], ['O0O0O', 'o000o', 'oo00o'], join('', $strArr));
    }

    public function decode(string $string = ''): string
    {
        $strArr = str_split(str_replace(['O0O0O', 'o000o', 'oo00o'], ['=', '+', '/'], $string), 2);
        $strCount = count($strArr);
        foreach (str_split($this->skey) as $key => $value) {
            $key <= $strCount && isset($strArr[$key]) && strlen($strArr[$key]) === 2 && $strArr[$key][1] === $value && $strArr[$key] = $strArr[$key][0];
        }
        return (string)base64_decode(join('', $strArr));
    }
}
