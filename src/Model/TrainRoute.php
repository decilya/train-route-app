<?php

namespace App\Model;

/**
 * Модель маршрута поезда
 * 
 * @package App\Model
 */
class TrainRoute
{
    /**
     * @var int|null ID записи
     */
    private ?int $id = null;
    
    /**
     * @var string Номер поезда
     */
    private string $trainNumber;
    
    /**
     * @var string Станция отправления
     */
    private string $fromStation;
    
    /**
     * @var string Станция прибытия
     */
    private string $toStation;
    
    /**
     * @var int День отправления
     */
    private int $departureDay;
    
    /**
     * @var int Месяц отправления
     */
    private int $departureMonth;
    
    /**
     * @var string Данные маршрута в JSON
     */
    private string $routeData;
    
    /**
     * @var \DateTime Дата создания
     */
    private \DateTime $createdAt;
    
    /**
     * @var \DateTime|null Дата обновления
     */
    private ?\DateTime $updatedAt = null;
    
    /**
     * Получить ID
     * 
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }
    
    /**
     * Установить ID
     * 
     * @param int $id
     * @return self
     */
    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }
    
    /**
     * Получить номер поезда
     * 
     * @return string
     */
    public function getTrainNumber(): string
    {
        return $this->trainNumber;
    }
    
    /**
     * Установить номер поезда
     * 
     * @param string $trainNumber
     * @return self
     */
    public function setTrainNumber(string $trainNumber): self
    {
        $this->trainNumber = $trainNumber;
        return $this;
    }
    
    /**
     * Получить станцию отправления
     * 
     * @return string
     */
    public function getFromStation(): string
    {
        return $this->fromStation;
    }
    
    /**
     * Установить станцию отправления
     * 
     * @param string $fromStation
     * @return self
     */
    public function setFromStation(string $fromStation): self
    {
        $this->fromStation = $fromStation;
        return $this;
    }
    
    /**
     * Получить станцию прибытия
     * 
     * @return string
     */
    public function getToStation(): string
    {
        return $this->toStation;
    }
    
    /**
     * Установить станцию прибытия
     * 
     * @param string $toStation
     * @return self
     */
    public function setToStation(string $toStation): self
    {
        $this->toStation = $toStation;
        return $this;
    }
    
    /**
     * Получить день отправления
     * 
     * @return int
     */
    public function getDepartureDay(): int
    {
        return $this->departureDay;
    }
    
    /**
     * Установить день отправления
     * 
     * @param int $departureDay
     * @return self
     */
    public function setDepartureDay(int $departureDay): self
    {
        $this->departureDay = $departureDay;
        return $this;
    }
    
    /**
     * Получить месяц отправления
     * 
     * @return int
     */
    public function getDepartureMonth(): int
    {
        return $this->departureMonth;
    }
    
    /**
     * Установить месяц отправления
     * 
     * @param int $departureMonth
     * @return self
     */
    public function setDepartureMonth(int $departureMonth): self
    {
        $this->departureMonth = $departureMonth;
        return $this;
    }
    
    /**
     * Получить данные маршрута
     * 
     * @return string
     */
    public function getRouteData(): string
    {
        return $this->routeData;
    }
    
    /**
     * Установить данные маршрута
     * 
     * @param string $routeData
     * @return self
     */
    public function setRouteData(string $routeData): self
    {
        $this->routeData = $routeData;
        return $this;
    }
    
    /**
     * Получить дату создания
     * 
     * @return \DateTime
     */
    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }
    
    /**
     * Установить дату создания
     * 
     * @param \DateTime $createdAt
     * @return self
     */
    public function setCreatedAt(\DateTime $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }
    
    /**
     * Получить дату обновления
     * 
     * @return \DateTime|null
     */
    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }
    
    /**
     * Установить дату обновления
     * 
     * @param \DateTime|null $updatedAt
     * @return self
     */
    public function setUpdatedAt(?\DateTime $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }
}