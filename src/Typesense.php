<?php

namespace Yb\Typesense;

use Yb\Typesense\Repositories\TypesenseRepository;
use Yb\Typesense\Transformers\TypesenseTransformer;
use Yb\Typesense\Validators\TypesenseValidator;

class Typesense
{

  /**
   * Validator instance
   *
   * @var TypesenseValidator
   */
  private ?TypesenseValidator $validator = null;

  /**
   * Transformer instance
   *
   * @var ?TypesenseTransformer
   */
  private ?TypesenseTransformer $transformer = null;

  /**
   * Repository instance
   *
   * @var ?TypesenseRepository
   */
  private ?TypesenseRepository $repository = null;

  /**
   * Constructor
   *
   * @param ?TypesenseValidator $validator Optional validator instance
   * @param ?TypesenseTransformer $transformer Optional transformer instance
   * @param ?TypesenseRepository $repository Optional repository instance
   * @return void
   */
  public function __construct(
    ?TypesenseValidator $validator = null,
    ?TypesenseTransformer $transformer = null,
    ?TypesenseRepository $repository = null
  ) {
    $this->validator = $validator;
    $this->transformer = $transformer;
    $this->repository = $repository;
  }

  /**
   * Set validator instance
   *
   * @param TypesenseValidator $validator
   * @return self
   */
  public function setValidator(TypesenseValidator $validator): self
  {
    $this->validator = $validator;
    return $this;
  }

  /**
   * Get validator instance
   *
   * @return TypesenseValidator
   */
  public function validator(): TypesenseValidator
  {
    return $this->validator ??= new TypesenseValidator();
  }

  /**
   * Set transformer instance
   *
   * @param TypesenseTransformer $transformer
   * @return self
   */
  public function setTransformer(TypesenseTransformer $transformer): self
  {
    $this->transformer = $transformer;
    return $this;
  }

  /**
   * Get  transformer
   *
   * @return TypesenseTransformer
   */
  public function transformer(): TypesenseTransformer
  {
    return $this->transformer ??= new TypesenseTransformer();
  }

  /**
   * Set repository
   *
   * @param TypesenseRepository $repository
   * @return self
   */
  public function setRepository(TypesenseRepository $repository): self
  {
    $this->repository = $repository;
    return $this;
  }

  /**
   * Get repository
   *
   * @return TypesenseRepository
   */
  public function repository(): TypesenseRepository
  {
    return $this->repository ??= new TypesenseRepository();
  }


}
