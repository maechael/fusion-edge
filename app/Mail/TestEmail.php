<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TestMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;
    public $viewName;
    public $subjectLine;

    public function __construct($viewName, $data, $subjectLine = 'Laravel Email')
    {
        $this->viewName = $viewName;
        $this->data = $data;
        $this->subjectLine = $subjectLine;
    }

    public function build()
    {
        return $this->subject($this->subjectLine)
                    ->view($this->viewName)
                    ->with('data', $this->data);
    }
}
