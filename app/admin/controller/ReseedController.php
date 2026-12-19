<?php

namespace app\admin\controller;

use app\common\HasClear;
use app\common\HasDelete;
use app\model\enums\ReseedStatusEnums;
use app\model\Reseed;
use plugin\admin\app\controller\Crud;
use support\exception\BusinessException;
use support\Request;
use support\Response;

/**
 * 自动辅种
 */
class ReseedController extends Crud
{
    use HasDelete, HasClear;

    /**
     * @var Reseed
     */
    protected $model = null;

    /**
     * 构造函数
     * @return void
     */
    public function __construct()
    {
        $this->model = new Reseed;
    }

    /**
     * 浏览
     * @return Response
     */
    public function index(): Response
    {
        return view('reseed/index');
    }

    /**
     * 插入
     * @param Request $request
     * @return Response
     * @throws BusinessException
     */
    public function insert(Request $request): Response
    {
        if ($request->method() === 'POST') {
            return parent::insert($request);
        }
        return view('reseed/insert');
    }

    /**
     * 更新
     * @param Request $request
     * @return Response
     * @throws BusinessException
     */
    public function update(Request $request): Response
    {
        if ($request->method() === 'POST') {
            return parent::update($request);
        }
        return view('reseed/update');
    }

    /**
     * 批量修改辅种状态。指定 ids 或显式传入 all: true 更新全部记录，二者互斥。
     * @throws BusinessException
     */
    public function batchStatus(Request $request): Response
    {
        $data = $request->canOnlyPost()->post();
        $value = $data['status'] ?? null;
        $status = (is_int($value) || (is_string($value) && ctype_digit($value)))
            ? ReseedStatusEnums::tryFrom((int)$value) : null;
        if (!$status) {
            return $this->fail('无效的辅种状态');
        }

        $builder = $this->model->where('status', '<>', $status->value);
        if (array_key_exists('ids', $data)) {
            if (array_key_exists('all', $data)) {
                return $this->fail('ids 和 all 不能同时传入');
            }
            $ids = $data['ids'];
            if (!is_array($ids) || !$ids) {
                return $this->fail('请选择辅种记录');
            }
            foreach ($ids as $id) {
                if ((!is_int($id) && !is_string($id)) || !filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                    return $this->fail('无效的辅种记录 ID');
                }
            }
            $builder->whereIn($this->model->getKeyName(), $ids);
        } elseif (($data['all'] ?? null) !== true || array_diff_key($data, ['status' => true, 'all' => true])) {
            return $this->fail('请指定 ids，或仅提交 status 和 all: true 以更新全部记录');
        }

        $count = $builder->update(['status' => $status->value]);
        return $this->success('ok', ['count' => $count]);
    }

    /**
     * 刷新辅种
     * @param Request $request
     * @return Response
     * @throws BusinessException
     */
    public function refresh(Request $request): Response
    {
        $request->canOnlyPost();
        if (!Reseed::getStatusEqFail()->count()) {
            return $this->fail('没有失败的种子，无需刷新');
        }

        if ($ids = $this->deleteInput($request)) {
            $primary_key = $this->model->getKeyName();
            $builder = Reseed::getStatusEqFail()->whereIn($primary_key, $ids);
        } else {
            $builder = Reseed::getStatusEqFail();
        }
        $count = $builder->update(['status' => ReseedStatusEnums::Default->value]);

        return $this->success('ok', ['count' => $count]);
    }
}
