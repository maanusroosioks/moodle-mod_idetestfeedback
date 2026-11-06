<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_idetestfeedback\event;

/**
 * Tests for the "feedback saved" event.
 *
 * @package    mod_idetestfeedback
 * @category   test
 * @copyright  2026 Maanus Roosioks
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_idetestfeedback\event\feedback_saved::class)]
final class feedback_saved_test extends \advanced_testcase {
    /** @var \context_module */
    private \context_module $context;

    /** @var \stdClass */
    private \stdClass $student;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('idetestfeedback', ['course' => $course->id]);
        $this->context = \context_module::instance($instance->cmid);
        $this->student = $this->getDataGenerator()->create_and_enrol($course, 'student');
    }

    /**
     * Creates the event, with valid defaults.
     *
     * @param array $overrides event data to override the valid defaults with
     * @param string[] $without keys to leave out of the event data
     * @return feedback_saved
     */
    private function create_event(array $overrides = [], array $without = []): feedback_saved {
        $data = array_merge([
            'objectid' => 42,
            'context' => $this->context,
            'relateduserid' => $this->student->id,
            'other' => ['written' => 1, 'cleared' => 0],
        ], $overrides);

        return feedback_saved::create(array_diff_key($data, array_flip($without)));
    }

    public function test_it_requires_relateduserid(): void {
        $this->expectException(\coding_exception::class);

        $this->create_event(without: ['relateduserid']);
    }

    /**
     * The counts the event must carry in 'other'.
     *
     * @return array[]
     */
    public static function count_provider(): array {
        return [
            'written' => ['written'],
            'cleared' => ['cleared'],
        ];
    }

    /**
     * Each count is required.
     *
     * @param string $key the count left out
     * @dataProvider count_provider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('count_provider')]
    public function test_it_requires_both_counts_in_other(string $key): void {
        $this->expectException(\coding_exception::class);

        $this->create_event(['other' => array_diff_key(['written' => 1, 'cleared' => 0], [$key => 0])]);
    }

    public function test_get_url_points_at_the_run_detail_page(): void {
        $event = $this->create_event(['objectid' => 99]);

        $url = $event->get_url();

        $this->assertSame((int) $this->context->instanceid, (int) $url->get_param('id'));
        $this->assertSame(99, (int) $url->get_param('runid'));
    }

    public function test_get_description_names_the_teacher_run_student_and_counts(): void {
        $this->setAdminUser();
        $event = $this->create_event(['objectid' => 7, 'other' => ['written' => 3, 'cleared' => 2]]);

        $description = $event->get_description();

        $this->assertStringContainsString("'7'", $description);
        $this->assertStringContainsString('wrote feedback on 3', $description);
        $this->assertStringContainsString('cleared it on 2', $description);
        $this->assertStringContainsString("'" . get_admin()->id . "'", $description);
        $this->assertStringContainsString("'" . $this->student->id . "'", $description);
    }

    public function test_it_can_be_triggered_and_captured(): void {
        $sink = $this->redirectEvents();

        $this->create_event()->trigger();

        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(feedback_saved::class, reset($events));
    }
}
