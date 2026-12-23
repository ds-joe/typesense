<?php

namespace Yb\Typesense\Tests;

use PHPUnit\Framework\TestCase;
use Yb\Typesense\Data\Query\DocumentExportParameter;
use Yb\Typesense\Data\Query\DocumentImportParameter;
use Yb\Typesense\Enums\Document\DocumentImportActionEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;

class DocumentParameterTest extends TestCase
{
  public function test_import_parameter_defaults(): void
  {
    $this->assertSame(
      ['action' => 'upsert', 'batch_size' => 500],
      (new DocumentImportParameter())->toArray()
    );
  }

  public function test_import_parameter_renders_action_and_batch_size(): void
  {
    $parameter = new DocumentImportParameter(DocumentImportActionEnum::CREATE, 100);

    $this->assertSame(['action' => 'create', 'batch_size' => 100], $parameter->toArray());
  }

  public function test_import_parameter_rejects_non_positive_batch_size(): void
  {
    $this->expectException(QueryProcessingException::class);

    new DocumentImportParameter(batchSize: 0);
  }

  public function test_export_parameter_omits_empty_values(): void
  {
    $this->assertSame([], (new DocumentExportParameter())->toArray());
  }

  public function test_export_parameter_renders_filter_and_fields(): void
  {
    $parameter = new DocumentExportParameter(
      filterBy: 'status:=active',
      includeFields: ['id', 'username'],
      excludeFields: ['created_at']
    );

    $this->assertSame([
      'filter_by' => 'status:=active',
      'include_fields' => 'id,username',
      'exclude_fields' => 'created_at',
    ], $parameter->toArray());
  }

  public function test_export_parameter_rejects_blank_filter(): void
  {
    $this->expectException(QueryProcessingException::class);

    new DocumentExportParameter(filterBy: '   ');
  }

  public function test_export_parameter_rejects_invalid_field_names(): void
  {
    $this->expectException(QueryProcessingException::class);

    new DocumentExportParameter(includeFields: ['']);
  }
}
