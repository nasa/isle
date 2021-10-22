<?php
namespace ISLE;

class Validate
{
    static public function email($email)
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \Exception('Invalid email format.');
        }
        return $email;
    }

    static public function stringLength($str, $min_length = 0, $max_length = null)
    {
        if(strlen($str) < $min_length) {
            throw new \Exception('String must be at least ' . $min_length . ' characters long.');
        }
        if (!is_null($max_length) && strlen($str) > $max_length) {
            throw new \Exception('String must be at most ' . $max_length . ' characters long.');
        }
        return $str;
    }

    static public function url($url)
    {
        if (($url = filter_var($url, FILTER_VALIDATE_URL)) === false){
            throw new \Exception('Invalid URL.');
        }
        return $url;
    }

    static public function date($date)
    {
        $date = \DateTime::createFromFormat('Y-m-d', $date);
        if ($date) {
            return $date->format('Y-m-d');
        } else {
            throw new \Exception('Invalid date.');
        }
    }
}
?>
