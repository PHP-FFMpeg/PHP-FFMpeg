<?php

namespace Tests\FFMpeg\Unit\Media;

use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFProbe\DataMapping\Format;
use FFMpeg\Format\Video\X264;
use FFMpeg\Media\Clip;
use FFMpeg\Media\Video;

class ClipTest extends AbstractMediaTestCase
{
    /**
     * @dataProvider provideBuildOptions
     */
    public function testBuildCommand($startValue, $durationValue, $commands)
    {
        $configuration = $this->getConfigurationMock();

        $driver = $this->getFFMpegDriverMock();
        $driver->expects($this->any())
            ->method('getConfiguration')
            ->will($this->returnValue($configuration));

        $ffprobe = $this->getFFProbeMock();

        $start = $this->getTimeCodeMock();
        $start->expects($this->once())
            ->method('__toString')
            ->will($this->returnValue($startValue));

        $duration = null;
        if (null !== $durationValue) {
            $duration = $this->getTimeCodeMock();
            $duration->expects($this->once())
                ->method('__toString')
                ->will($this->returnValue($durationValue));
        }

        $outputPathfile = '/target/file';

        $format = $this->getMockBuilder('FFMpeg\Format\VideoInterface')->getMock();
        $format->expects($this->any())
            ->method('getPasses')
            ->will($this->returnValue(1));
        $format->expects($this->any())
            ->method('getExtraParams')
            ->will($this->returnValue([]));

        $clip = new Clip($this->getVideoMock(__FILE__), $driver, $ffprobe, $start, $duration);
        $fc = $clip->getFinalCommand($format, $outputPathfile);

        $this->assertCount(1, $fc);
        $this->assertStringStartsWith(implode(' ', $commands), $fc[0]);
    }

    public function testProgressUsesClipDuration()
    {
        $driver = $this->getFFMpegDriverMock();
        $driver->method('getConfiguration')->willReturn($this->getConfigurationMock());
        $driver->expects($this->once())->method('command')->willReturnCallback(function ($commands, $errors, $listeners) {
            $listeners[0]->handle('err', 'size=1kB time=00:00:01.00 bitrate=8kbits/s');
            $listeners[0]->handle('err', 'size=5kB time=00:00:05.00 bitrate=8kbits/s');
        });
        $ffprobe = $this->getFFProbeMock();
        $ffprobe->method('format')->willReturn(new Format(['duration' => 100, 'size' => 102400]));
        $video = new Video(__FILE__, $driver, $ffprobe);
        $format = (new X264())->setPasses(1);
        $format->on('progress', function ($media, $format, $percent) use (&$progress) {
            $progress = $percent;
        });

        $video->clip(TimeCode::fromSeconds(30), TimeCode::fromSeconds(10))->save($format, 'out.mp4');

        $this->assertEquals(50, $progress);
    }

    public function provideBuildOptions()
    {
        return [
            ['SS01', null, [
                '-y', '-ss', 'SS01',
                '-i', __FILE__, ],
            ],
            ['SS02', 'D02', [
                '-y', '-ss', 'SS02',
                '-i', __FILE__,
                '-t', 'D02', ],
            ],
        ];
    }
}
