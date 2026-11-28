<?php

/**
 * webtrees: online genealogy
 * Copyright (C) 2026 webtrees development team
 *                    <http://webtrees.net>
 *
 * Fancy Research Links (webtrees custom module):
 * Copyright (C) 2023 Carmen Just
 *                    <https://justcarmen.nl>
 *
 * Fancy Simple media display module (webtrees custom module):
 * Copyright (C) 2023 Carmen Just
 *                    <https://justcarmen.nl>
 *
 * RepositoryHierarchy (webtrees custom module):
 * Copyright (C) 2026 Markus Hemprich
 *                    <http://www.familienforschung-hemprich.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace Jefferson49\Webtrees\Module\RepositoryHierarchy;

use Fisharebest\Webtrees\Module\ModuleDataFixInterface;
use Fisharebest\Webtrees\Tree;
use Illuminate\Support\Collection as IlluminateCollection;


/**
 * ExtendedImportExport module for webtrees versions up to 2.2
 */
class RepositoryHierarchy22 extends RepositoryHierarchy implements ModuleDataFixInterface
{
    /**
     * XREFs of source records that might need fixing.
     *
     * @param Tree                 $tree
     * @param array<string,string> $params
     *
     * @return ?IlluminateCollection<int,string>
     */
    protected function sourcesToFix(Tree $tree, array $params): ?IlluminateCollection
    {
        return $this->sourcesToFixGeneric($tree, $params);
    }
}
