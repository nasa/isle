<?php

namespace NASA\ISLE;

class ViewUtility
{
    const NULL_LABEL = '-';

    protected static $format_info;

    public static function addButton(string $node): string
    {
        return '
<button type="button" data-form="' . $node . '" class="btn btn-primary">
  <i class="bi-plus-lg me-1"></i>
  Add ' . ucwords($node) . '
</button>';
    }

    public static function alert(string $type, string $content): string
    {
        return \Bggardner\StaticTools\Bootstrap::alert($type, $content, true);
    }

    public static function categoryTreeStrings(int $id, $separator = ' > '): array
    {
        return Service::execute('
  SELECT
    GROUP_CONCAT(`ancestors`.`name` ORDER BY `ancestors`.`left` ASC SEPARATOR "' . $separator . '") AS `name`
  FROM
    `' . Settings::get('table_prefix') . 'categories` AS `nodes`
    CROSS JOIN `' . Settings::get('table_prefix') . 'categories` AS `ancestors`
  WHERE
    `nodes`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
    AND `ancestors`.`id` != 1
    AND `nodes`.`id` IN (
      SELECT `category`
      FROM `' . Settings::get('table_prefix') . 'model_categories`
      WHERE `model` = ?
    )
  GROUP BY `nodes`.`id`
  ORDER BY `nodes`.`name`',
            [['value' => $id, 'type' => \PDO::PARAM_INT]]
        )->fetchAll(\PDO::FETCH_COLUMN, 0);
    }

    public static function collapsibleTree(string $tree): string
    {
        ob_start();
        $stmt = Service::execute('
  SELECT
    `nodes`.*,
    (
      SELECT `id`
      FROM `' . Settings::get('table_prefix') . $tree . '` AS `ancestors`
      WHERE
        `nodes`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
        AND `nodes`.`id` != `ancestors`.`id`
      ORDER BY `ancestors`.`right` - `ancestors`.`left` ASC
      LIMIT 1
    ) AS `parent`
  FROM `' . Settings::get('table_prefix') . $tree . '` AS `nodes`
  ORDER BY `nodes`.`name`');
        $nodes = [];
        $parents = [];
        while ($node = $stmt->fetch()) {
            $nodes[$node['id']] = $node;
            $parents[$node['parent']][] = $node['id'];
        }

        return '
<ul class="btn-toggle-nav list-unstyled my-2">
  ' . static::recurseCollapsibleTree($tree, $nodes, $parents) . '
</ul>';
    }

    public static function buildUrl(string $page, $id = ''): string
    {
        $url = Settings::get('web_root') . '/' . $page . (Settings::get('short_urls') ? '' : '.php');
        $url .= ($id ? (Settings::get('short_urls') ? '/' : '?id=') : '') . $id;
        return $url;
    }

    public static function numberFormat($number): string
    {
        return \Bggardner\StaticTools\Miscellaneous::numberFormat($number);
    }

    public static function hiddenInputs(array $params): string
    {
        $flattened = QueryString::get($params)->flatten();
        $inputs = [];
        foreach ($flattened as $key => $value) {
            $inputs[] = '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">';
        }
        return implode("\n", $inputs);
    }

    public static function listAttachments(array $attachments): string
    {
        return implode(
            '<br>',
            array_map(
                function($attachment) {
                    $filename = substr($attachment['hash'], 0, 2) . '/' . $attachment['hash'];
                    return '
      ' . ($attachment['image'] ? '<img src="' . Settings::get('web_root') . '/uploads/images/thumbs/' . $filename . '.jpg">' : '') . '
      <a href="' . Settings::get('web_root') . '/uploads.php?hash=' . $attachment['hash'] . '&name=' . $attachment['name'] . '">
        ' . $attachment['name'] . '
      </a>';
                },
                $attachments
            )
        );
    }

    public static function modal(string $title, string $body, bool $delete_button = false): string
    {
       ob_start();

       if ($delete_button) {
          echo '
        <div class="flex-grow-1">
          <div class="btn-group">
            <button type="button" class="btn btn-danger dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
              Delete
            </button>
            <ul class="dropdown-menu">
              <li><span class="dropdown-item fw-bold lh-1 disabled text-reset">Are you sure?</span><li>
              <li><span class="dropdown-item lh-1 disabled text-reset">All related data will be deleted.</span><li>
              <li><span class="dropdown-item lh-1 disabled text-reset">This action cannot be undone.</span><li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="#">Confirm Delete</a><li>
            </ul>
          </div>
        </div>';
        }

        echo '
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Submit</button>
      </div>';

        return \Bggardner\StaticTools\Bootstrap::modal($title, $body, ob_get_clean());
    }

    public static function pagination(int $count): string
    {
        $settings = Settings::get('pagination');
        $limit = Service::getUserData('results_per_page') ?? $settings['results_per_page'];
        $page_limit = $settings['pages_to_display'];

        return \Bggardner\StaticTools\Bootstrap::pagination($count, $limit, $page_limit);
    }

    protected static function recurseCollapsibleTree(string $tree, array $nodes, array $parents, int $root_id = 1): string
    {
        ob_start();
        $active_node = intval(QueryString::get($tree) ?? 1);
        $expand = $nodes[$root_id]['left'] < $nodes[$active_node]['left'] && $nodes[$root_id]['right'] > $nodes[$active_node]['right'];
        $has_children = isset($parents[$root_id]);
        echo '
<li>
  <button class="btn btn-toggle align-items-center rounded' . ($expand ? '' : ' collapsed') . ($has_children ? '" data-bs-toggle="collapse" data-bs-target="#' . $tree . '-' . $root_id . '" aria-expanded="' . ($expand ? 'true' : 'false') : ' invisible') . '"></button>
  <a href="?' . ($active_node == $root_id ? QueryString::get()->remove([$tree, 'page'])->build() : QueryString::get()->remove(['page'])->merge([$tree => $root_id])->build()) . '" class="link-dark' . ($active_node == $root_id ? ' fw-bold' : '') . '">
      ' . htmlspecialchars($nodes[$root_id]['name']) . '
  </a>';
        if ($has_children) {
            echo '
  <div class="collapse ' . $tree . ' ms-3' . ($expand ? ' show' : '') . '" id="' . $tree . '-' . $root_id . '">
    <ul class="btn-toggle-nav list-unstyled">';
            foreach ($parents[$root_id] as $child_id) {
                echo static::{__FUNCTION__}($tree, $nodes, $parents, $child_id);
            }
            echo '
    </ul>
  </div>';
        }
        echo '
</li>';
        return ob_get_clean();
    }

    public static function return() {
        if (isset($_POST['referrer'])) {
            $uri = base64_decode($_POST['referrer']);
            $uri = urldecode($uri ?: '');
        }

        \Bggardner\StaticTools\Miscellaneous::return($uri ?? null);
    }

    public static function sortLink(string $field, array $fields, ?string $type = 'alpha'): string
    {
        return \Bggardner\StaticTools\Bootstrap::sortLink($field, $fields, $type);
    }

    public static function treeStrings(string $tree, array $ids, string $separator = ' > '): array
    {
        if (!count($ids)) {
            return [];
        }
        return Service::execute('
  SELECT
    GROUP_CONCAT(`ancestors`.`name` ORDER BY `ancestors`.`left` ASC SEPARATOR "' . $separator . '") AS `name`
  FROM
    `' . Settings::get('table_prefix') . $tree . '` AS `nodes`
    CROSS JOIN `' . Settings::get('table_prefix') . $tree . '` AS `ancestors`
  WHERE
    `nodes`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
    AND `ancestors`.`id` != 1
    AND `nodes`.`id` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
  GROUP BY `nodes`.`id`
  ORDER BY `nodes`.`name`',
            array_map(
                function($id) { return ['value' => $id, 'type' => \PDO::PARAM_INT]; },
                $ids
            )
        )->fetchAll(\PDO::FETCH_COLUMN, 0);
    }

    public static function treeNodeForm(string $tree, string $title): string
    {
        $stmt = Service::execute('
  SELECT
    `nodes`.*,
    (
      SELECT `id`
      FROM `' . Settings::get('table_prefix') . $tree . '` AS `ancestors`
      WHERE
        `nodes`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
        AND `nodes`.`id` != `ancestors`.`id`
      ORDER BY `ancestors`.`right` - `ancestors`.`left` ASC
      LIMIT 1
    ) AS `parent`
  FROM `' . Settings::get('table_prefix') . $tree . '` AS `nodes`
  ORDER BY `nodes`.`name`');
        $match = false;
        $nodes_by_id = [];
        $nodes_by_parent = [];
        while ($node = $stmt->fetch()) {
            $match = $match || ($node['id'] ?? true) == (QueryString::get('id') ?? false);
            $nodes_by_id[$node['id']] = $node;
            $nodes_by_parent[$node['parent']][] = $node['id'];
        }
        if (!is_null(QueryString::get('id'))) {
            if (!$match) {
                throw new \Exception($title . ' id [' . QueryString::get('id') . '] does not exist!');
            }
            $node = $nodes_by_id[QueryString::get('id')];
        } else {
            $node = [];
        }
        $parent_id = $_SESSION['post']['parent'] ?? ($node['parent'] ?? 1);
        $parent_name = $parent_id == 1 ? '' : ($_SESSION['post']['parent_name'] ?? ($nodes_by_id[$node['parent'] ?? null]['name'] ?? ''));
        ob_start();
        echo '
<form action="" method="post" autocomplete="off" class="needs-validation" novalidate>
  <input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">
  <input type="hidden" name="referrer" value="' . ($_GET['referrer'] ?? '') . '">
  ' . (isset($node['id']) ? '<input type="hidden" name="id" value="' . $node['id'] . '">' : '') . '
  <div class="form-floating">
    <input id="name" type="text" name="name" class="form-control" value="' . ($_SESSION['post']['name'] ?? ($node['name'] ?? '')) . '" required>
    <label for="name">Name</label>
  </div>
  <div class="form-floating">
    <input type="text" name="parent_name" class="form-control singular" data-autocomplete="' . $tree . '" data-target="parent" value="' . ($parent_name ? $parent_name . '" readonly' : '"') . '>
    ' . ($parent_name ? '<div class="btn text-secondary position-absolute bottom-0 start-0" data-role="clear"><i class="bi-x-lg"></i></div>' : '') . '
    <input type="hidden" id="parent" name="parent" value="' . $parent_id . '">
    <label for="parent">Parent</label>
  </div>';
        if (isset($_SESSION['post']['error'])) {
            echo '
  <div class="is-invalid"></div>
  <div class="invalid-feedback">' . htmlspecialchars($_SESSION['post']['error']) . '</div>';
        }
        echo '
</form>';
        return static::modal(
            (is_null(QueryString::get('id')) ? 'Add' : 'Edit') . ' ' . $title,
            ob_get_clean(),
            !is_null(QueryString::get('id'))
        );
    }

    public static function treePage(string $tree, string $title): string
    {
        ob_start();
        echo '
<div class="d-flex gap-3">
  <aside class="sidebar">';

        if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
            echo static::addButton(strtolower($title));
        } else {
            echo '<div class="btn pe-none">&nbsp;</div>';
        }

        echo static::collapsibleTree($tree);

        echo '
  </aside>
  <div class="d-table flex-grow-1">
    <form method="get" id="filters">
      <div class="d-flex gap-3">';

        echo static::hiddenInputs(['sort', $tree]);

        Select::from('
  `' . Settings::get('table_prefix') . $tree . '` AS `nodes`
  CROSS JOIN `' . Settings::get('table_prefix') . $tree . '` AS `ancestors`
        ');

        Select::andWhere('
  `nodes`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
  AND `ancestors`.`left` > (
    SELECT `left` FROM `' . Settings::get('table_prefix') . $tree . '`
    WHERE `id` = ?
  )
            ',
            [['value' => QueryString::get($tree) ?? 1, 'type' => \PDO::PARAM_INT]]
        );

        if (!is_null(QueryString::get('q'))) {
            Select::andWhere(
                '`nodes`.`name` LIKE ? OR `nodes`.`name` LIKE ?',
                [
                    ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
                    ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR]
                ]
            );
        }

        Select::groupBy('`nodes`.`id`');

        require __DIR__ . '/../views/filters/search.php';

        echo '
      </div>
    </form>';

        if (Select::count()) {

            $sort_fields = [
                'name' => 'ASC',
                'ancestry' => 'ASC'
            ];

            echo static::pagination(Select::count());

            echo '
    <div class="table-responsive">
      <table data-node="' . strtolower($title) . '" class="table table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th scope="col"></td>
            <th scope="col">Name' . static::sortLink('name', $sort_fields) . '</td>
            <th scope="col">Hierarchy' . static::sortLink('ancestry', $sort_fields) . '</td>
            <th scope="col"></td>
          </tr>
        </thead>
        <tbody>';

            Select::orderBy($sort_fields);
            $stmt = Select::select('
  `nodes`.`id`,
  `nodes`.`name` AS `name`,
  GROUP_CONCAT(`ancestors`.`name` ORDER BY `ancestors`.`left` ASC SEPARATOR " &gt; ") AS `ancestry`
            ');

            while ($node = $stmt->fetch()) {
                $ancestry = array_map('htmlspecialchars', explode(' &gt; ', $node['ancestry']));
                array_pop($ancestry);
                $ancestry = implode(' &gt; ', $ancestry);
                echo '
          <tr data-id="' . $node['id'] . '">
            <td>';

                if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
                    echo '<button type="button" data-role="edit" class="btn"><i class="bi-pencil-square"></i></button>';
                }

                echo '</td>
            <td>' . htmlspecialchars($node['name']) . '</td>
            <td>' . ($ancestry ?: '<span class="fst-italic text-secondary">(root ' . strtolower($title) . ')</span>') . '</td>
            <td>
              <a class="btn btn-sm btn-info" href="' . static::buildUrl('assets') . '?' . strtolower($title) . '=' . $node['id'] . '">
                <i class="bi-search"></i>
              </a>
            </td>
          </tr>';
            }

            echo '
        </tbody>
      </table>
    </div>';

            echo static::pagination(Select::count());

        } else {

            echo '
    <div class="mt-3">
      ' . static::alert('info', 'No' . (Select::hasWhere() ? ' matching' : '') . ' ' . $tree . ' found.') . '
    </div>';
        }

        echo '
  </div>
</div>';
        return ob_get_clean();
    }
}
