<?php

namespace Tests\Unit;

use App\Support\PortfolioPresentation;
use PHPUnit\Framework\TestCase;

class PortfolioPresentationTest extends TestCase
{
    public function test_named_tokens_are_independent_of_title_and_colour_count(): void
    {
        $colours = PortfolioPresentation::colours('#222222, #FFFFFF, #bb5566');
        $this->assertSame(['Night','Snow','Coral'], PortfolioPresentation::roles('Mobile: Night, Snow, Coral', $colours, false));
        $this->assertCount(3, PortfolioPresentation::roles('', $colours, true));
        $this->assertSame([], PortfolioPresentation::roles('Landscape', $colours, false));
        $this->assertSame([], PortfolioPresentation::colours('#111111,invalid'));
    }

    public function test_states_follow_structure_and_preserve_copy(): void
    {
        $rows = PortfolioPresentation::states("Ready: Book a seat\nLoading: Reserving\nSuccess: Reserved", false);
        $this->assertSame(['default','pending','success'], array_column($rows, 2));
        $this->assertSame('Book a seat', $rows[0][1]);
        $this->assertSame([], PortfolioPresentation::states("Subject: Summer\nBody: A new season", true));
    }
}
