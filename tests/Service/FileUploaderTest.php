<?php

namespace App\Tests\Service;

use App\Service\FileUploader;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileUploaderTest extends KernelTestCase
{
    public function testActivityImagesUseSafeNamesAndCanBeReplaced(): void
    {
        self::bootKernel();
        $uploader = static::getContainer()->get(FileUploader::class);
        $oldName = null;
        $newName = null;
        $firstPath = $this->temporaryPng();
        $secondPath = $this->temporaryPng();

        try {
            $oldName = $uploader->upload(new UploadedFile($firstPath, '../../unsafe.png', 'image/png', null, true), 'activities');
            self::assertMatchesRegularExpression('/^unsafe-[a-f0-9]{12}\.png$/', $oldName);
            self::assertFileExists(dirname(__DIR__, 2).'/public/uploads/activities/'.$oldName);

            $newName = $uploader->upload(new UploadedFile($secondPath, 'activity.png', 'image/png', null, true), 'activities', $oldName);
            self::assertNotSame($oldName, $newName);
            self::assertFileDoesNotExist(dirname(__DIR__, 2).'/public/uploads/activities/'.$oldName);
            self::assertFileExists(dirname(__DIR__, 2).'/public/uploads/activities/'.$newName);
        } finally {
            $uploader->remove($oldName, 'activities');
            $uploader->remove($newName, 'activities');
            if (is_file($firstPath)) {
                unlink($firstPath);
            }
            if (is_file($secondPath)) {
                unlink($secondPath);
            }
        }
    }

    private function temporaryPng(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'gw-activity-');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL1vQAAAABJRU5ErkJggg==', true));
        return $path;
    }
}
