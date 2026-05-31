<?php

namespace App\Console\Commands;

use App\Services\Documentation\ApiStudioApiGuideGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('docs:generate-api-guide')]
#[Description('Generate the API Studio API Creation & Management Guide as a DOCX document')]
class GenerateApiStudioApiGuide extends Command
{
    public function handle(ApiStudioApiGuideGenerator $generator): int
    {
        $this->info('Generating API Studio API guide...');

        $path = $generator->generate();

        $size = number_format(filesize($path) / 1024, 1);
        $this->info("Document generated: {$path} ({$size} KB)");

        return self::SUCCESS;
    }
}
