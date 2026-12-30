<?php

namespace Tests\FFMpeg\Unit\Filters\Audio;

use FFMpeg\Coordinate\TimeCode;
use FFMpeg\Filters\Audio\AudioClipFilter;
use FFMpeg\Filters\Audio\AudioFilters;
use FFMpeg\Format\AudioInterface;
use Tests\FFMpeg\Unit\TestCase;

class AudioClipTest extends TestCase
{
    public function testClipping()
    {
        $capturedFilter = null;

        $audio = $this->getAudioMock();
        $audio->expects($this->once())
            ->method('addFilter')
            ->with($this->isInstanceOf('FFMpeg\Filters\Audio\AudioClipFilter'))
            ->will($this->returnCallback(function ($filter) use (&$capturedFilter) {
                $capturedFilter = $filter;
            }));
        $format = $this->getMockBuilder('FFMpeg\Format\AudioInterface')->getMock();

        $filters = new AudioFilters($audio);

        $filters->clip(TimeCode::fromSeconds(5));
        $this->assertEquals([0 => '-ss', 1 => '00:00:05.00', 2 => '-acodec', 3 => 'copy'], $capturedFilter->apply($audio, $format));
    }

    public function testClippingRespectsEncodingOptions()
    {
        $filter = new AudioClipFilter(TimeCode::fromSeconds(5));
        $audio = $this->getAudioMock();

        foreach (['getAudioChannels' => 1, 'getAudioKiloBitrate' => 192, 'getAudioCodec' => 'aac'] as $method => $value) {
            $format = $this->createMock(AudioInterface::class);
            $format->method($method)->willReturn($value);

            $this->assertSame(['-ss', '00:00:05.00'], $filter->apply($audio, $format));
        }
    }

    public function testClippingWithDuration()
    {
        $capturedFilter = null;

        $audio = $this->getAudioMock();
        $audio->expects($this->once())
            ->method('addFilter')
            ->with($this->isInstanceOf('FFMpeg\Filters\Audio\AudioClipFilter'))
            ->will($this->returnCallback(function ($filter) use (&$capturedFilter) {
                $capturedFilter = $filter;
            }));
        $format = $this->getMockBuilder('FFMpeg\Format\AudioInterface')->getMock();

        $filters = new AudioFilters($audio);

        $filters->clip(TimeCode::fromSeconds(5), TimeCode::fromSeconds(5));
        $this->assertEquals([0 => '-ss', 1 => '00:00:05.00', 2 => '-t', 3 => '00:00:05.00', 4 => '-acodec', 5 => 'copy'], $capturedFilter->apply($audio, $format));
    }
}
